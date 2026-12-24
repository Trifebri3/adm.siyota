<?php

namespace App\Services;

use RuntimeException;

/**
 * Cryptographic Key & Page-Chain Service (Ed25519 via ext-sodium + SHA-256).
 *
 * Menyediakan tanda tangan digital asimetris Ed25519 yang dapat diverifikasi
 * secara offline selamanya menggunakan Public Key YOTA.
 */
class CryptoKeyService
{
    private const KEY_DIR = 'app/keys';
    private const PRIVATE_KEY_FILE = 'yota_ed25519.key';
    private const PUBLIC_KEY_FILE = 'yota_ed25519.pub';

    private string $secretKey;
    private string $publicKey;

    public function __construct()
    {
        if (!function_exists('sodium_crypto_sign_keypair')) {
            throw new RuntimeException('Fungsi Ed25519 (ext-sodium atau paragonie/sodium_compat) wajib tersedia.');
        }

        $this->loadOrGenerateKeys();
    }

    /**
     * Memuat keypair dari .env atau storage/app/keys, atau generate otomatis jika belum ada.
     */
    private function loadOrGenerateKeys(): void
    {
        $envPrivate = env('YOTA_SIGNING_PRIVATE_KEY');
        $envPublic  = env('YOTA_SIGNING_PUBLIC_KEY');

        if (!empty($envPrivate) && !empty($envPublic)) {
            $sk = self::base64UrlDecode($envPrivate);
            $pk = self::base64UrlDecode($envPublic);
            if (strlen($sk) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES && strlen($pk) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                $this->secretKey = $sk;
                $this->publicKey = $pk;
                return;
            }
        }

        $keyDir = storage_path(self::KEY_DIR);
        $skPath = $keyDir . DIRECTORY_SEPARATOR . self::PRIVATE_KEY_FILE;
        $pkPath = $keyDir . DIRECTORY_SEPARATOR . self::PUBLIC_KEY_FILE;

        if (file_exists($skPath) && file_exists($pkPath)) {
            $sk = self::base64UrlDecode(trim((string) file_get_contents($skPath)));
            $pk = self::base64UrlDecode(trim((string) file_get_contents($pkPath)));

            if (strlen($sk) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES && strlen($pk) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                $this->secretKey = $sk;
                $this->publicKey = $pk;
                return;
            }
        }

        // Generate keypair Ed25519 baru secara aman
        if (!is_dir($keyDir)) {
            mkdir($keyDir, 0700, true);
        }

        $keypair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($keypair);
        $this->publicKey = sodium_crypto_sign_publickey($keypair);

        file_put_contents($skPath, self::base64UrlEncode($this->secretKey));
        file_put_contents($pkPath, self::base64UrlEncode($this->publicKey));
        @chmod($skPath, 0600);
        @chmod($pkPath, 0644);
    }

    /**
     * Tanda tangani pesan menggunakan Ed25519 Private Key.
     * Mengembalikan signature 64-byte dalam format base64url.
     */
    public function sign(string $message): string
    {
        $sig = sodium_crypto_sign_detached($message, $this->secretKey);
        return self::base64UrlEncode($sig);
    }

    /**
     * Verifikasi tanda tangan Ed25519 (bisa offline murni dengan public key).
     */
    public function verify(string $message, string $base64UrlSignature, ?string $publicKeyBase64Url = null): bool
    {
        try {
            $sig = self::base64UrlDecode($base64UrlSignature);
            $pk  = $publicKeyBase64Url ? self::base64UrlDecode($publicKeyBase64Url) : $this->publicKey;

            if (strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return false;
            }

            return sodium_crypto_sign_verify_detached($sig, $message, $pk);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getPublicKeyBase64Url(): string
    {
        return self::base64UrlEncode($this->publicKey);
    }

    public function getPublicKeyHex(): string
    {
        return strtoupper(bin2hex($this->publicKey));
    }

    /**
     * Fingerprint 16 karakter hex dari Public Key (untuk identifikasi cepat di QR & footer).
     */
    public function getPublicKeyFingerprint(): string
    {
        return strtoupper(substr(hash('sha256', $this->publicKey), 0, 16));
    }

    /**
     * Membangun Cryptographic Page-Lock Chain (rantai hash per halaman).
     *
     * Setiap halaman i dikunci oleh:
     *   C_0 = SHA256("YOTA-CHAIN-V2|" || docUuid || "|" || originalFileHash)
     *   C_i = SHA256(C_{i-1} || "|P" || i || "|" || H_i)
     *   S_i = Ed25519_Sign("YOTA-PAGE-LOCK|" || docUuid || "|P" || i || "|" || C_i)
     *   PageLockKey_i = YK-P{i}-XXXX-XXXX-XXXX-XXXX
     *
     * Master Root Hash R = C_N mengikat seluruh halaman 1..N dalam urutan persis.
     *
     * @param string $docUuid
     * @param string $originalFileHash
     * @param array<int, string> $pageContentHashes Map [1 => sha256_page1, 2 => sha256_page2, ...]
     * @return array{
     *   genesis_hash: string,
     *   chain_root_hash: string,
     *   master_signature: string,
     *   public_key_fingerprint: string,
     *   pages: array<int, array{
     *     page: int,
     *     content_hash: string,
     *     prev_chain_hash: string,
     *     chain_hash: string,
     *     lock_key: string,
     *     ed25519_sig: string
     *   }>
     * }
     */
    public function buildPageChain(string $docUuid, string $originalFileHash, array $pageContentHashes): array
    {
        ksort($pageContentHashes);

        $genesis = hash('sha256', "YOTA-CHAIN-V2|{$docUuid}|{$originalFileHash}");
        $prevChain = $genesis;
        $pages = [];

        foreach ($pageContentHashes as $pageNo => $contentHash) {
            $chainHash = hash('sha256', "{$prevChain}|P{$pageNo}|{$contentHash}");
            $pageSignMessage = "YOTA-PAGE-LOCK|{$docUuid}|P{$pageNo}|{$chainHash}";
            $pageSig = $this->sign($pageSignMessage);

            // Derive human-readable Cryptographic Page Lock Key
            $sigHex = strtoupper(bin2hex(self::base64UrlDecode($pageSig)));
            $cHex = strtoupper($chainHash);
            $lockKey = sprintf(
                'YK-P%d-%s-%s-%s-%s',
                $pageNo,
                substr($cHex, 0, 4),
                substr($cHex, 4, 4),
                substr($sigHex, 0, 4),
                substr($sigHex, 4, 4)
            );

            $pages[$pageNo] = [
                'page'            => (int) $pageNo,
                'content_hash'    => $contentHash,
                'prev_chain_hash' => $prevChain,
                'chain_hash'      => $chainHash,
                'lock_key'        => $lockKey,
                'ed25519_sig'     => $pageSig,
            ];

            $prevChain = $chainHash;
        }

        $chainRootHash = $prevChain;
        $masterMessage = "YOTA-DOC-ROOT|{$docUuid}|" . count($pages) . "|{$chainRootHash}";
        $masterSignature = $this->sign($masterMessage);

        return [
            'genesis_hash'           => $genesis,
            'chain_root_hash'        => $chainRootHash,
            'master_signature'       => $masterSignature,
            'public_key_fingerprint' => $this->getPublicKeyFingerprint(),
            'pages'                  => $pages,
        ];
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url string.');
        }
        return $decoded;
    }
}
