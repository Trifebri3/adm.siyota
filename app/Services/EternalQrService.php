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
 * Menggunakan format ultra-ringkas Y2 sehingga QR Code berukuran besar modulnya,
 * sangat cepat & mudah di-scan oleh semua kamera HP (iPhone & Android) bahkan di ukuran 20mm,
 * namun tetap membawa tanda tangan digital Ed25519 yang sah & dapat diverifikasi offline selamanya.
 *
 * Format QR:
 *   https://adm.siyota.or.id/verify/{token}#Y2.{base64url(compact_payload)}.{base64url(ed25519_sig)}
 */
class EternalQrService
{
    public const PROTOCOL_PREFIX = 'Y2';
    public const LEGACY_PREFIX = 'YOTA1';

    public function __construct(
        private readonly CryptoKeyService $crypto
    ) {}

    /**
     * Membangun payload QR Abadi ultra-ringkas (Y2) + tanda tangan Ed25519.
     */
    public function buildEternalQrPayload(
        Document $document,
        DocumentSignature $signature,
        Official $official,
        string $chainRootHash,
        int $totalPages
    ): array {
        $signedAt = $signature->signed_at ?? now();
        $shortId = strtoupper(substr(str_replace('-', '', $signature->signature_uuid), 0, 12));
        $signerName = mb_substr(trim((string) $official->name), 0, 28);
        $pg = $signature->page_number . '/' . $totalPages;
        $ts = $signedAt->utc()->timestamp;
        $rh = strtoupper(substr($chainRootHash, 0, 16));
        $pk = substr($this->crypto->getPublicKeyFingerprint(), 0, 8);

        // Format ringkas pipe-delimited (~75 bytes) agar QR tetap longgar & super mudah di-scan!
        $compactString = implode('|', [$shortId, $signerName, $pg, $ts, $rh, $pk]);
        $encodedPayload = CryptoKeyService::base64UrlEncode($compactString);
        $signingInput = self::PROTOCOL_PREFIX . '.' . $encodedPayload;
        $ed25519Sig = $this->crypto->sign($signingInput);

        $eternalToken = $signingInput . '.' . $ed25519Sig;

        $baseUrl = rtrim((string) config('app.url', 'https://adm.siyota.or.id'), '/');
        $verifyUrl = $baseUrl . '/verify/' . $document->verification_token;
        $qrContent = $verifyUrl . '#' . $eternalToken;

        return [
            'qr_content'        => $qrContent,
            'eternal_token'     => $eternalToken,
            'ed25519_signature' => $ed25519Sig,
            'payload'           => [
                'v'   => self::PROTOCOL_PREFIX,
                'id'  => $shortId,
                'doc' => mb_substr(trim((string) $document->title), 0, 60),
                'sg'  => $signerName,
                'pg'  => $pg,
                'ts'  => $signedAt->utc()->format('Y-m-d\TH:i:s\Z'),
                'rh'  => $rh,
                'pk'  => $pk,
            ],
        ];
    }

    /**
     * Membangun payload QR Abadi (Y2 Ed25519) khusus untuk Lampiran PDF yang terhubung ke Surat.
     */
    public function buildAttachmentQrPayload(
        Document $document,
        string $attachmentToken,
        string $chainRootHash,
        int $totalPages,
        ?\DateTimeInterface $sealedAt = null
    ): array {
        $sealedAt = $sealedAt ?? now();
        $shortId = 'LMP' . strtoupper(substr(str_replace('-', '', $attachmentToken), 0, 9));
        $docRef = trim((string) ($document->letter_number ?: $document->title));
        $label = mb_substr('LAMPIRAN ' . $docRef, 0, 28);
        $pg = $totalPages . ' Hal';
        $ts = $sealedAt->getTimestamp();
        $rh = strtoupper(substr($chainRootHash, 0, 16));
        $pk = substr($this->crypto->getPublicKeyFingerprint(), 0, 8);

        $compactString = implode('|', [$shortId, $label, $pg, $ts, $rh, $pk]);
        $encodedPayload = CryptoKeyService::base64UrlEncode($compactString);
        $signingInput = self::PROTOCOL_PREFIX . '.' . $encodedPayload;
        $ed25519Sig = $this->crypto->sign($signingInput);

        $eternalToken = $signingInput . '.' . $ed25519Sig;

        $baseUrl = rtrim((string) config('app.url', 'https://adm.siyota.or.id'), '/');
        $verifyUrl = $baseUrl . '/verify-lampiran/' . $attachmentToken;
        $qrContent = $verifyUrl . '#' . $eternalToken;

        return [
            'qr_content'        => $qrContent,
            'eternal_token'     => $eternalToken,
            'ed25519_signature' => $ed25519Sig,
        ];
    }

    /**
     * Verifikasi OFFLINE murni untuk QR Abadi (mendukung Y2 terbaru & YOTA1 lama).
     */
    public function verifyEternalToken(string $rawInput, ?string $publicKeyBase64Url = null): array
    {
        $input = trim($rawInput);

        if (str_contains($input, '#')) {
            $input = trim(substr($input, strpos($input, '#') + 1));
        }

        $parts = explode('.', $input);
        if (count($parts) !== 3) {
            return [
                'valid'     => false,
                'protocol'  => null,
                'reason'    => 'Format kode QR tidak dikenali.',
                'payload'   => null,
                'signature' => null,
            ];
        }

        [$prefix, $encodedPayload, $signature] = $parts;
        if (!in_array($prefix, [self::PROTOCOL_PREFIX, self::LEGACY_PREFIX, 'YOTA1-PL'], true)) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Format sertifikat tidak dikenali.',
                'payload'   => null,
                'signature' => $signature,
            ];
        }

        $signingInput = $prefix . '.' . $encodedPayload;
        $isValidSig = $this->crypto->verify($signingInput, $signature, $publicKeyBase64Url);

        try {
            $decodedRaw = CryptoKeyService::base64UrlDecode($encodedPayload);
            if ($prefix === self::PROTOCOL_PREFIX) {
                $fields = explode('|', $decodedRaw);
                $payload = [
                    'ID Tanda Tangan' => $fields[0] ?? '-',
                    'Penandatangan'   => $fields[1] ?? '-',
                    'Halaman'         => $fields[2] ?? '-',
                    'Waktu Sah (UTC)' => isset($fields[3]) && is_numeric($fields[3])
                        ? gmdate('d/m/Y H:i:s', (int) $fields[3]) . ' UTC'
                        : ($fields[3] ?? '-'),
                    'Kode Integritas' => $fields[4] ?? '-',
                    'ID Kunci Resmi'  => $fields[5] ?? '-',
                    'pg'              => $fields[2] ?? '-',
                ];
            } else {
                $payload = json_decode($decodedRaw, true, 512, JSON_THROW_ON_ERROR);
            }
        } catch (\Throwable $e) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Data sertifikat rusak atau tidak dapat dibaca.',
                'payload'   => null,
                'signature' => $signature,
            ];
        }

        if (!$isValidSig) {
            return [
                'valid'     => false,
                'protocol'  => $prefix,
                'reason'    => 'Tanda tangan digital TIDAK VALID. Data dokumen kemungkinan telah diubah atau dipalsukan.',
                'payload'   => $payload,
                'signature' => $signature,
            ];
        }

        return [
            'valid'     => true,
            'protocol'  => $prefix,
            'reason'    => 'Sertifikat Tanda Tangan Digital SAH & TERVERIFIKASI.',
            'payload'   => $payload,
            'signature' => $signature,
        ];
    }

    /**
     * Render QR Code menjadi PNG beresolusi tinggi 100% LOKAL dengan standar ISO (quiet zone 4 modul,
     * kontras hitam pekat murni, ECC H 30% agar logo tengah tidak mengganggu pemindaian HP).
     */
    public function generateQrPng(
        string $content,
        int $sizePx = 700,
        ?string $logoPath = null,
        string $ecc = 'H'
    ): string {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD wajib aktif untuk render QR Code lokal.');
        }

        $ecLevel = match (strtoupper($ecc)) {
            'L' => ErrorCorrectionLevel::L(),
            'M' => ErrorCorrectionLevel::M(),
            'Q' => ErrorCorrectionLevel::Q(),
            default => ErrorCorrectionLevel::H(),
        };

        $qrCode = Encoder::encode($content, $ecLevel, 'UTF-8');
        $matrix = $qrCode->getMatrix();
        $matrixWidth = $matrix->getWidth();
        $matrixHeight = $matrix->getHeight();

        // Standar ISO QR: minimal 4 modul border putih (quiet zone) agar kamera HP langsung mengunci fokus!
        $quietZone = 4;
        $totalModules = $matrixWidth + ($quietZone * 2);
        $moduleSize = max(4, (int) floor($sizePx / $totalModules));
        $imgSize = $totalModules * $moduleSize;

        $image = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0); // Hitam pekat murni untuk kontras scan maksimal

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
                        $black
                    );
                }
            }
        }

        // Overlay logo proporsional (15% dari area QR aktif -> sangat aman untuk ECC H 30%)
        if ($logoPath && file_exists($logoPath)) {
            $logoImg = @imagecreatefrompng($logoPath);
            if ($logoImg) {
                $logoW = imagesx($logoImg);
                $logoH = imagesy($logoImg);
                $activeQrPx = $matrixWidth * $moduleSize;
                $targetLogoSize = (int) round($activeQrPx * 0.15);
                $pad = max(4, (int) round($targetLogoSize * 0.12));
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
