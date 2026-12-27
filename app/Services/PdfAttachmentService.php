<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class PdfAttachmentService
{
    public function __construct(
        private readonly CryptoKeyService $crypto,
        private readonly EternalQrService $eternalQr,
        private readonly PdfCompressionService $compressor,
        private readonly PdfSignatureService $pdfSigner
    ) {}

    /**
     * Memproses upload lampiran PDF:
     * 1. Verifikasi ketat file benar-benar PDF (magic bytes %PDF-).
     * 2. Kompresi PDF agar ringan & hemat penyimpanan.
     * 3. Bangun Cryptographic Page-Lock Chain (SHA-256 + Ed25519) yang terikat ke Surat induk.
     * 4. Stempel tanda verifikasi kriptografi (QR Abadi + Footer Kunci Halaman) pada PDF.
     * 5. Kompresi akhir & hitung hash integritas final.
     */
    public function storeAndSeal(
        Document $document,
        UploadedFile $file,
        string $title,
        ?string $description,
        ?int $userId
    ): DocumentAttachment {
        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            throw new \RuntimeException('File PDF lampiran tidak ditemukan saat diunggah.');
        }

        // Validasi ketat magic bytes PDF (%PDF-)
        $header = @file_get_contents($realPath, false, null, 0, 5);
        if ($header !== '%PDF-') {
            throw new \InvalidArgumentException('File yang diunggah bukan file PDF yang valid. Hanya file PDF yang diperbolehkan.');
        }

        $originalSize = (int) filesize($realPath);
        $originalHash = hash_file('sha256', $realPath);
        $verificationToken = (string) Str::uuid();
        $sealedAt = now();

        $tempDir = storage_path('app/temp_attachments');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $workPath = $tempDir . DIRECTORY_SEPARATOR . 'work_' . $verificationToken . '.pdf';
        copy($realPath, $workPath);

        $tempFilesToClean = [$workPath];

        try {
            // 1. Kompresi awal agar file ringan & ternormalisasi untuk FPDI
            $preCompression = $this->compressor->compress($workPath);
            $compressionMethod = $preCompression['method'];
            $totalPages = max(1, (int) $preCompression['total_pages']);

            // 2. Bangun Cryptographic Page-Lock Chain (mengikat lampiran ke surat induk)
            $fpdiReadable = $this->compressor->isReadableByFpdi($workPath);
            $pageContentHashes = [];

            if ($fpdiReadable) {
                $pageInfo = $this->pdfSigner->extractPageHashesAndDimensions($workPath);
                $totalPages = max(1, (int) $pageInfo['total_pages']);
                $pageContentHashes = $pageInfo['page_hashes'];
            } else {
                $pageContentHashes = [1 => $originalHash];
            }

            // Seed kriptografi mengikat token lampiran + token surat induk + hash file asli
            $boundOriginHash = hash('sha256', $document->verification_token . '|' . $originalHash);
            $chain = $this->crypto->buildPageChain(
                $verificationToken,
                $boundOriginHash,
                $pageContentHashes
            );

            // 3. Bangun Eternal QR Payload (Ed25519 offline-verifiable)
            $eternal = $this->eternalQr->buildAttachmentQrPayload(
                $document,
                $verificationToken,
                $chain['chain_root_hash'],
                $totalPages,
                $sealedAt
            );

            // 4. Tentukan path output akhir
            $slugTitle = Str::slug(mb_substr($title, 0, 60)) ?: 'lampiran';
            $outputRelPath = sprintf(
                'documents/attachments/doc_%d_%s_%s.pdf',
                $document->id,
                $slugTitle,
                substr(str_replace('-', '', $verificationToken), 0, 8)
            );
            $outputFullPath = storage_path('app/public/' . $outputRelPath);

            if (!is_dir(dirname($outputFullPath))) {
                mkdir(dirname($outputFullPath), 0775, true);
            }

            // 5. Stempel Tanda Verifikasi Kriptografi (QR + Footer Kunci) ke PDF
            if ($fpdiReadable) {
                $this->stampCryptographicMark(
                    $workPath,
                    $outputFullPath,
                    $document,
                    $title,
                    $chain,
                    $eternal,
                    $totalPages,
                    $tempDir,
                    $tempFilesToClean
                );

                // 6. Kompresi akhir setelah stempel agar tetap ringan
                try {
                    $postCompression = $this->compressor->compress($outputFullPath);
                    $compressionMethod = $postCompression['method'];
                } catch (\Throwable $e) {
                    Log::warning('Post-stamp attachment compression skipped: ' . $e->getMessage());
                }
            } else {
                copy($workPath, $outputFullPath);
                Log::warning("Lampiran {$verificationToken} tidak terbaca FPDI untuk stempel visual; disimpan terkompresi dengan segel hash & Ed25519.");
            }

            $finalSize = file_exists($outputFullPath) ? (int) filesize($outputFullPath) : $originalSize;
            $sealedHash = hash_file('sha256', $outputFullPath);

            $pageLockKeys = [];
            foreach ($chain['pages'] as $pg => $entry) {
                $pageLockKeys[$pg] = [
                    'page'            => $pg,
                    'lock_key'        => $entry['lock_key'],
                    'chain_hash'      => $entry['chain_hash'],
                    'prev_chain_hash' => $entry['prev_chain_hash'],
                    'ed25519_sig'     => $entry['ed25519_sig'],
                ];
            }

            return DocumentAttachment::create([
                'document_id'            => $document->id,
                'user_id'                => $userId,
                'title'                  => trim($title),
                'description'            => $description ? trim($description) : null,
                'original_filename'      => $file->getClientOriginalName(),
                'file_path'              => $outputRelPath,
                'verification_token'     => $verificationToken,
                'original_hash'          => $originalHash,
                'sealed_hash'            => $sealedHash,
                'chain_root_hash'        => $chain['chain_root_hash'],
                'ed25519_signature'      => $chain['master_signature'],
                'public_key_fingerprint' => $chain['public_key_fingerprint'],
                'eternal_qr_payload'     => $eternal['qr_content'],
                'page_lock_keys'         => $pageLockKeys,
                'total_pages'            => $totalPages,
                'original_size_bytes'    => $originalSize,
                'compressed_size_bytes'  => $finalSize,
                'compression_method'     => $compressionMethod,
                'sealed_at'              => $sealedAt,
            ]);
        } finally {
            foreach ($tempFilesToClean as $tmp) {
                if (file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Menempelkan Tanda Verifikasi Kriptografi pada PDF lampiran:
     * - Footer kriptografi di setiap halaman (Nomor Surat, Hal X/N, Kode Kunci Ed25519).
     * - Badge QR Code Verifikasi Abadi (Ed25519) di sudut kanan bawah halaman pertama.
     */
    private function stampCryptographicMark(
        string $sourcePath,
        string $outputPath,
        Document $document,
        string $title,
        array $chain,
        array $eternal,
        int $pageCount,
        string $tempDir,
        array &$tempFilesToClean
    ): void {
        $pdf = new Fpdi();
        $pdf->SetCompression(true);
        $pdf->SetCreator('YOTA Adiwidya Center Cryptographic Attachment Vault (Ed25519)');
        $pdf->SetAuthor('YOTA Adiwidya Center');
        $pdf->SetTitle('Lampiran: ' . $title);
        $pdf->SetSubject(sprintf(
            'LAMPIRAN | PARENT:%s | ROOT:%s | PK:%s',
            $document->verification_token,
            strtoupper($chain['chain_root_hash']),
            $chain['public_key_fingerprint']
        ));
        $pdf->SetKeywords(implode(' ', [
            'YOTA-LAMPIRAN-V2',
            'ED25519',
            'DOC:' . $document->id,
            'PAGES:' . $pageCount,
            'ROOT:' . strtoupper(substr($chain['chain_root_hash'], 0, 32)),
            'PK:' . $chain['public_key_fingerprint'],
        ]));

        // Render QR Verifikasi Lampiran
        $logoPath = public_path('logo-yota.png');
        $qrPng = $this->eternalQr->generateQrPng(
            $eternal['qr_content'],
            520,
            file_exists($logoPath) ? $logoPath : null,
            'H'
        );
        $qrPath = $tempDir . DIRECTORY_SEPARATOR . 'att_qr_' . uniqid() . '.png';
        file_put_contents($qrPath, $qrPng);
        $tempFilesToClean[] = $qrPath;

        $pdf->setSourceFile($sourcePath);

        $docRefRaw = $document->letter_number ?: $document->title;
        // Konversi aman ke ASCII untuk font Helvetica bawaan FPDF
        $docRefClean = preg_replace('/[^\x20-\x7E]/', '', (string) $docRefRaw);
        if (strlen($docRefClean) > 38) {
            $docRefClean = substr($docRefClean, 0, 35) . '...';
        }

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $tpl = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($tpl);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->SetMargins(0, 0, 0);
            $pdf->SetAutoPageBreak(false);
            $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);

            $pageW = (float) $size['width'];
            $pageH = (float) $size['height'];
            $pageEntry = $chain['pages'][$pageNo] ?? reset($chain['pages']);

            // 1. Stempel QR Verifikasi Kriptografi di sudut kanan bawah halaman 1
            if ($pageNo === 1) {
                $qrSize = 15.0;
                $boxPad = 1.2;
                $boxW = $qrSize + ($boxPad * 2);
                $boxH = $qrSize + ($boxPad * 2) + 3.0;
                $boxX = max(4.0, $pageW - 12.0 - $boxW);
                $boxY = max(4.0, $pageH - 8.2 - $boxH);

                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetDrawColor(16, 185, 129); // Emerald-500 border
                $pdf->SetLineWidth(0.3);
                $pdf->Rect($boxX, $boxY, $boxW, $boxH, 'DF');

                $pdf->Image($qrPath, $boxX + $boxPad, $boxY + $boxPad, $qrSize, $qrSize, 'PNG');

                $pdf->SetFont('Helvetica', 'B', 4.6);
                $pdf->SetTextColor(5, 150, 105);
                $pdf->SetXY($boxX, $boxY + $boxPad + $qrSize + 0.3);
                $pdf->Cell($boxW, 2.4, 'VERIFIKASI LAMPIRAN', 0, 0, 'C');
            }

            // 2. Footer Verifikasi Kriptografi di setiap halaman
            $marginX = 12.0;
            $pillH = 5.2;
            $pillY = $pageH - 6.8;
            $pillW = max(40.0, $pageW - ($marginX * 2));

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetDrawColor(203, 213, 225);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect($marginX, $pillY, $pillW, $pillH, 'DF');

            $pdf->SetFont('Helvetica', '', 6.0);
            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetXY($marginX + 2, $pillY + 0.9);
            $footerText = sprintf(
                'Lampiran Terverifikasi Kriptografi (Ed25519)  |  Surat: %s  |  Hal %d/%d  |  Kunci: %s',
                $docRefClean ?: ('ID#' . $document->id),
                $pageNo,
                $pageCount,
                $pageEntry['lock_key'] ?? strtoupper(substr($chain['chain_root_hash'], 0, 12))
            );
            $pdf->Cell($pillW - 4, 3.4, $footerText, 0, 0, 'C');
        }

        $pdf->Output($outputPath, 'F');
    }
}
