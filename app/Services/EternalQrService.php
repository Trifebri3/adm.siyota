<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentSignature;
use App\Models\Official;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;

/**
 * Eternal QR Service ("QR Abadi").
 *
 * Menghasilkan QR Code unik yang berisi sertifikat kriptografi Ed25519
 * self-contained sehingga tetap SAH, UNIK, dan DAPAT DIVERIFIKASI OFFLINE
 * meskipun aplikasi web / server / database sudah tidak ada lagi.
 *
 * Format QR:
 *   https://adm.siyota.org/verify/{verification_token}#YOTA1.{base64url(payload)}.{base64url(ed25519_sig)}
 *
 * QR juga di-render 100% LOKAL menggunakan BaconQrCode Encoder + PHP GD
 * tanpa bergantung pada API pihak ketiga.
 */
class EternalQrService
{
    public const PROTOCOL_PREFIX = 'YOTA1';

    public function __construct(
        private readonly CryptoKeyService $crypto
    ) {}

    /**
     * Membangun payload QR Abadi + Ed25519 signature untuk 1 tanda tangan.
     *
     * @return array{qr_content: string, eternal_token: string, ed25519_signature: string, payload: array}
     */
    public function buildEternalQrPayload(
        Document $document,
        DocumentSignature $signature,
        Official $official,
        string $chainRootHash,
        int $totalPages
    ): array {
        $signedAt = $signature->signed_at ?? now();
        $signerDisplay = trim($official->name . ($signature->signer_label ? ' (' . $signature->signer_label . ')' : ''));

        // Payload ringkas namun lengkap & deterministik
        $payload = [
            'v'   => self::PROTOCOL_PREFIX,
            'id'  => strtoupper(substr(str_replace('-', '', $signature->signature_uuid), 0, 16)),
            'doc' => mb_substr(trim((string) $document->title), 0, 60),
            'tp'  => mb_substr(trim((string) $document->doc_type), 0, 28),
            'sg'  => mb_substr($signerDisplay, 0, 52),
            'pos' => mb_substr(trim((string) ($official->position ?? '')), 0, 36),
            'pg'  => $signature->page_number . '/' . $totalPages,
            'ts'  => $signedAt->utc()->format('Y-m-d\TH:i:s\Z'),
            'rh'  => strtoupper(substr($chainRootHash, 0, 32)),
            'pk'  => $this->crypto->getPublicKeyFingerprint(),
        ];

        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encodedPayload = CryptoKeyService::base64UrlEncode($jsonPayload);
        $signingInput = self::PROTOCOL_PREFIX . '.' . $encodedPayload;
        $ed25519Sig = $this->crypto->sign($signingInput);

        $eternalToken = $signingInput . '.' . $ed25519Sig;

        // Hybrid URL: online langsung buka halaman verifikasi, offline tetap bawa sertifikat Ed25519 lengkap
        $baseUrl = rtrim((string) config('app.url', 'https://adm.siyota.org'), '/');
        $verifyUrl = $baseUrl . '/verify/' . $document->verification_token;
        $qrContent = $verifyUrl . '#' . $eternalToken;

        return [
            'qr_content'        => $qrContent,
            'eternal_token'     => $eternalToken,
            'ed25519_signature' => $ed25519Sig,
            'payload'           => $payload,
        ];
    }

    /**
     * Membangun payload micro-QR untuk kunci pengaman halaman sebelumnya (Page Lock).
     */
    public function buildPageLockQrPayload(
        Document $document,
        array $pageChainEntry,
        string $chainRootHash,
        int $totalPages
    ): string {
        $payload = [
            'v'   => 'YOTA1-PL',
            'pg'  => $pageChainEntry['page'] . '/' . $totalPages,
            'key' => $pageChainEntry['lock_key'],
            'ch'  => strtoupper(substr($pageChainEntry['chain_hash'], 0, 20)),
            'rh'  => strtoupper(substr($chainRootHash, 0, 20)),
            'pk'  => $this->crypto->getPublicKeyFingerprint(),
        ];

        $encoded = CryptoKeyService::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $sig = $this->crypto->sign('YOTA1-PL.' . $encoded);

        return 'YOTA1-PL.' . $encoded . '.' . $sig;
    }

    /**
     * Verifikasi OFFLINE murni untuk QR Abadi (tidak membutuhkan database/server!).
     *
     * @return array{valid: bool, protocol: ?string, reason: string, payload: ?array, signature: ?string}
     */
    public function verifyEternalToken(string $rawInput, ?string $publicKeyBase64Url = null): array
    {
        $input = trim($rawInput);

        // Ekstrak bagian setelah '#' jika input berupa URL lengkap
        if (str_contains($input, '#')) {
            $fragment = substr($input, strpos($input, '#') + 1);
            $input = trim($fragment);
        }

        $parts = explode('.', $input);
        if (count($parts) !== 3) {
            return [
                'valid'     => false,
                'protocol'  => null,
                'reason'    => 'Format token QR Abadi tidak valid (harus PREFIX.PAYLOAD.SIGNATURE).',
                'payload'   => null,
                'signature' => null,
            ];
        }

        [$prefix, $encodedPayload, $signature] = $parts;
        if (!in_array($prefix, [self::PROTOCOL_PREFIX, 'YOTA1-PL'], true)) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Protokol sertifikat tidak dikenali: ' . $prefix,
                'payload'   => null,
                'signature' => $signature,
            ];
        }

        $signingInput = $prefix . '.' . $encodedPayload;
        $isValidSig = $this->crypto->verify($signingInput, $signature, $publicKeyBase64Url);

        try {
            $decodedJson = CryptoKeyService::base64UrlDecode($encodedPayload);
            $payload = json_decode($decodedJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Payload rusak atau tidak dapat didekode.',
                'payload'   => null,
                'signature' => $signature,
            ];
        }

        if (!$isValidSig) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Tanda tangan kriptografi Ed25519 TIDAK VALID! Data kemungkinan telah dimodifikasi/dipalsukan.',
                'payload'   => $payload,
                'signature' => $signature,
            ];
        }

        return [
            'valid'     => true,
            'protocol'  => $prefix,
            'reason'    => 'Sertifikat kriptografi Ed25519 SAH & TERVERIFIKASI OFFLINE.',
            'payload'   => $payload,
            'signature' => $signature,
        ];
    }

    /**
     * Render QR Code menjadi PNG binary 100% LOKAL menggunakan BaconQrCode + PHP GD.
     * Tidak memanggil API eksternal apapun.
     */
    public function generateQrPng(
        string $content,
        int $sizePx = 500,
        ?string $logoPath = null,
        string $ecc = 'Q'
    ): string {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD wajib aktif untuk render QR Code lokal.');
        }

        $ecLevel = match (strtoupper($ecc)) {
            'L' => ErrorCorrectionLevel::L(),
            'M' => ErrorCorrectionLevel::M(),
            'H' => ErrorCorrectionLevel::H(),
            default => ErrorCorrectionLevel::Q(),
        };

        $qrCode = Encoder::encode($content, $ecLevel, 'UTF-8');
        $matrix = $qrCode->getMatrix();
        $matrixWidth = $matrix->getWidth();
        $matrixHeight = $matrix->getHeight();

        $quietZone = 2; // 2 modul border putih
        $totalModules = $matrixWidth + ($quietZone * 2);
        $moduleSize = max(2, (int) floor($sizePx / $totalModules));
        $imgSize = $totalModules * $moduleSize;

        $image = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $dark  = imagecolorallocate($image, 15, 23, 42); // Slate-900 crisp dark

        imagefilledrectangle($image, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($y = 0; $y < $matrixHeight; $y++) {
            for ($x = 0; $x < $matrixWidth; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = ($x + $quietZone) * $moduleSize;
                    $py = ($y + $quietZone) * $moduleSize;
                    imagefilledrectangle(
                        $image,
                        $px,
                        $py,
                        $px + $moduleSize - 1,
                        $py + $moduleSize - 1,
                        $dark
                    );
                }
            }
        }

        // Overlay logo di tengah (maks 18% agar aman untuk ECC Q/H)
        if ($logoPath && file_exists($logoPath)) {
            $logoImg = @imagecreatefrompng($logoPath);
            if ($logoImg) {
                $logoW = imagesx($logoImg);
                $logoH = imagesy($logoImg);
                $targetLogoSize = (int) round($imgSize * 0.18);
                $pad = max(4, (int) round($targetLogoSize * 0.14));
                $boxSize = $targetLogoSize + ($pad * 2);
                $boxX = (int) round(($imgSize - $boxSize) / 2);
                $boxY = (int) round(($imgSize - $boxSize) / 2);

                imagefilledrectangle($image, $boxX, $boxY, $boxX + $boxSize, $boxY + $boxSize, $white);
                imagecopyresampled(
                    $image,
                    $logoImg,
                    $boxX + $pad,
                    $boxY + $pad,
                    0,
                    0,
                    $targetLogoSize,
                    $targetLogoSize,
                    $logoW,
                    $logoH
                );
                imagedestroy($logoImg);
            }
        }

        ob_start();
        imagepng($image, null, 9);
        $pngData = ob_get_clean();
        imagedestroy($image);

        return (string) $pngData;
    }
}
