<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentEncryption;
use App\Models\DocumentSignature;
use App\Models\Official;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class PdfSignatureService
{
    public function __construct(
        private readonly CryptoKeyService $crypto,
        private readonly EternalQrService $eternalQr,
        private readonly PdfCompressionService $compressor
    ) {}

    /**
     * TAHAP 1: Tanda Tangan Multi-Halaman & Multi-TTD dengan Cryptographic Page-Lock Chain
     * dan QR Abadi (Ed25519 Offline-Verifiable).
     *
     * @param Document $document
     * @param array<int, array{
     *   official_id: int,
     *   signer_label?: ?string,
     *   page_number: int,
     *   pos_x: float,
     *   pos_y: float,
     *   qr_size: float
     * }>|null $signaturesInput
     */
    public function signDocument(Document $document, ?array $signaturesInput = null): Document
    {
        $sourcePath = storage_path('app/public/' . $document->original_file_path);
        if (!file_exists($sourcePath)) {
            throw new \RuntimeException("File PDF asli tidak ditemukan: {$sourcePath}");
        }

        // 1. Hitung jumlah halaman & hash deterministik tiap halaman
        $pageInfo = $this->extractPageHashesAndDimensions($sourcePath);
        $pageCount = $pageInfo['total_pages'];
        $pageContentHashes = $pageInfo['page_hashes'];

        // 2. Bangun Cryptographic Page-Lock Chain (SHA-256 Chain + Ed25519 per halaman)
        $originalHash = $document->checksum ?: hash_file('sha256', $sourcePath);
        $chain = $this->crypto->buildPageChain(
            $document->verification_token,
            $originalHash,
            $pageContentHashes
        );

        // 3. Normalisasi daftar tanda tangan (Multi-TTD)
        $normalizedSignatures = $this->normalizeSignatures($document, $signaturesInput, $pageCount);

        // 4. Simpan record DocumentSignature & bangun QR Abadi unik untuk tiap TTD
        $savedSignatures = DB::transaction(function () use ($document, $normalizedSignatures, $chain, $pageCount) {
            $document->signatures()->delete();

            $created = [];
            foreach ($normalizedSignatures as $sigData) {
                $official = Official::find($sigData['official_id']) ?? $document->official;
                if (!$official) {
                    throw new \RuntimeException('Pejabat penandatangan tidak ditemukan.');
                }

                $sigModel = DocumentSignature::create([
                    'document_id'       => $document->id,
                    'official_id'       => $official->id,
                    'signed_by_user_id' => $sigData['signed_by_user_id'] ?? null,
                    'signer_label'      => $sigData['signer_label'] ?? null,
                    'page_number'       => $sigData['page_number'],
                    'pos_x'             => $sigData['pos_x'],
                    'pos_y'             => $sigData['pos_y'],
                    'qr_size'           => $sigData['qr_size'],
                    'signature_uuid'    => !empty($sigData['signature_uuid']) ? $sigData['signature_uuid'] : (string) Str::uuid(),
                    'signed_at'         => $sigData['signed_at'] ?? now(),
                ]);

                $eternal = $this->eternalQr->buildEternalQrPayload(
                    $document,
                    $sigModel,
                    $official,
                    $chain['chain_root_hash'],
                    $pageCount
                );

                $sigModel->update([
                    'eternal_qr_payload' => $eternal['qr_content'],
                    'ed25519_signature'  => $eternal['ed25519_signature'],
                ]);

                $sigModel->setRelation('official', $official);
                $created[] = [
                    'model'   => $sigModel,
                    'eternal' => $eternal,
                ];
            }

            return $created;
        });

        // Kelompokkan TTD berdasarkan nomor halaman
        $signaturesByPage = [];
        foreach ($savedSignatures as $entry) {
            $pg = $entry['model']->page_number;
            $signaturesByPage[$pg][] = $entry;
        }

        // 5. Render PDF Final dengan FPDI + Kompresi + Page-Lock Chain + Multi-TTD QR Abadi
        $pdf = new Fpdi();
        $pdf->SetCompression(true);
        $pdf->SetCreator('YOTA Adiwidya Center Cryptographic E-Sign v2.0 (Ed25519)');
        $pdf->SetAuthor('YOTA Adiwidya Center');
        $pdf->SetTitle($document->title);
        $pdf->SetSubject('CHAIN_ROOT:' . strtoupper($chain['chain_root_hash']) . ' | PK:' . $chain['public_key_fingerprint']);
        $pdf->SetKeywords(implode(' ', [
            'YOTA-CRYPTO-V2',
            'ED25519',
            'PAGES:' . $pageCount,
            'SIGS:' . count($savedSignatures),
            'ROOT:' . strtoupper(substr($chain['chain_root_hash'], 0, 32)),
            'PK:' . $chain['public_key_fingerprint'],
        ]));

        $pdf->setSourceFile($sourcePath);
        $tempDir = storage_path('app/temp_qr');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $tempFilesToClean = [];

        try {
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->SetMargins(0, 0, 0);
                $pdf->SetAutoPageBreak(false);
                $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height'], true);

                $pageSigs = $signaturesByPage[$pageNo] ?? [];
                $pageChainEntry = $chain['pages'][$pageNo];

                // A. Jika dokumen multi-halaman (>1) DAN halaman ini bukan halaman bertanda tangan terakhir
                //    (atau halaman sebelumnya sebelum TTD), kunci halaman dengan Cryptographic Page-Lock Stamp + Micro-QR!
                $isMultiPage = $pageCount > 1;
                $hasSignaturesOnThisPage = !empty($pageSigs);

                if ($isMultiPage && (!$hasSignaturesOnThisPage || $pageNo < $pageCount)) {
                    $this->stampPageLockSeal(
                        $pdf,
                        $document,
                        $pageChainEntry,
                        $chain['chain_root_hash'],
                        $pageCount,
                        $size['width'],
                        $size['height'],
                        $tempDir,
                        $tempFilesToClean
                    );
                }

                // B. Tempel SEMUA QR Abadi pada halaman ini (mendukung 1, 2, 3+ TTD dalam 1 halaman/dokumen)
                if ($hasSignaturesOnThisPage) {
                    foreach ($pageSigs as $entry) {
                        $this->stampEternalQrSignature(
                            $pdf,
                            $entry['model'],
                            $entry['eternal'],
                            $size['width'],
                            $size['height'],
                            $tempDir,
                            $tempFilesToClean
                        );
                    }

                    // Footer kriptografi master pada halaman bertanda tangan
                    if (!$isMultiPage || $pageNo === $pageCount) {
                        $this->stampMasterFooter(
                            $pdf,
                            $chain['chain_root_hash'],
                            $chain['public_key_fingerprint'],
                            $pageNo,
                            $pageCount,
                            $size['width'],
                            $size['height']
                        );
                    }
                }
            }

            $fileName = $document->buildCleanFileName(null, $document->id . '_' . time());
            $outputPath = 'documents/signed/' . $fileName;
            $fullPath = storage_path('app/public/' . $outputPath);

            if (!is_dir(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0775, true);
            }

            $pdf->Output($fullPath, 'F');
        } finally {
            foreach ($tempFilesToClean as $tmp) {
                if (file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }

        // 6. Kompresi akhir agar PDF signed tetap ringan & hemat penyimpanan
        try {
            $this->compressor->compress($fullPath);
        } catch (\Throwable $e) {
            Log::warning('Post-sign PDF compression skipped: ' . $e->getMessage());
        }

        $finalHash = hash_file('sha256', $fullPath);
        $firstSig = $savedSignatures[0]['model'];

        // 7. Simpan hash final, root chain, Ed25519 signature & per-page keys ke DB
        $document->update([
            'signed_file_path'  => $outputPath,
            'hash_final'        => $finalHash,
            'chain_root_hash'   => $chain['chain_root_hash'],
            'ed25519_signature' => $chain['master_signature'],
            'total_pages'       => $pageCount,
            'pos_x'             => $firstSig->pos_x,
            'pos_y'             => $firstSig->pos_y,
            'qr_size'           => $firstSig->qr_size,
            'status'            => 'signed',
        ]);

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

        DocumentEncryption::updateOrCreate(
            ['document_id' => $document->id],
            [
                'original_hash'          => $originalHash,
                'sealed_hash'            => $finalHash,
                'algorithm'              => 'sha256',
                'total_pages'            => $pageCount,
                'page_hashes'            => $pageContentHashes,
                'page_lock_keys'         => $pageLockKeys,
                'chain_root_hash'        => $chain['chain_root_hash'],
                'ed25519_signature'      => $chain['master_signature'],
                'public_key_fingerprint' => $chain['public_key_fingerprint'],
                'sealed_at'              => now(),
            ]
        );

        return $document->fresh(['official', 'signatures.official', 'encryption']);
    }

    /**
     * TAHAP 2: Apply Ultra Secret Cryptographic Seal & Simpan Final.
     */
    public function applyKriptografiWatermark(Document $document, string $tempPath): Document
    {
        $pdf = new Fpdi();
        $pdf->SetCompression(true);
        $pdf->SetCreator('YOTA Adiwidya Center Ultra-Secret Vault (Ed25519)');
        $pdf->SetAuthor('YOTA Adiwidya Center');
        $pdf->SetTitle($document->title);

        $encryption = DocumentEncryption::where('document_id', $document->id)->first();
        $rootHash = $document->chain_root_hash ?? ($encryption->chain_root_hash ?? hash_file('sha256', $tempPath));
        $pkFingerprint = $this->crypto->getPublicKeyFingerprint();

        $pdf->SetSubject('ULTRA_SECRET | ROOT:' . strtoupper($rootHash) . ' | PK:' . $pkFingerprint);

        $pageCount = $pdf->setSourceFile($tempPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->SetMargins(0, 0, 0);
            $pdf->SetAutoPageBreak(false);
            $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height'], true);
        }

        $finalName = $document->buildCleanFileName('ULTRA_SECRET', $document->id . '_' . time());
        $finalPath = 'documents/final/' . $finalName;
        $fullPath = storage_path('app/public/' . $finalPath);

        if (!is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0775, true);
        }

        $pdf->Output($fullPath, 'F');

        try {
            $this->compressor->compress($fullPath);
        } catch (\Throwable $e) {
            Log::warning('Ultra Secret post-compression skipped: ' . $e->getMessage());
        }

        $sealedHash = hash_file('sha256', $fullPath);
        $ultraSig = $this->crypto->sign("YOTA-ULTRA-SECRET|{$document->verification_token}|{$rootHash}|{$sealedHash}");

        $document->update([
            'signed_file_path'  => $finalPath,
            'hash_final'        => $sealedHash,
            'ed25519_signature' => $ultraSig,
            'status'            => 'ultra_secret',
        ]);

        DocumentEncryption::updateOrCreate(
            ['document_id' => $document->id],
            [
                'original_hash'          => $encryption->original_hash ?? $document->checksum ?? hash_file('sha256', $tempPath),
                'sealed_hash'            => $sealedHash,
                'algorithm'              => 'sha256',
                'total_pages'            => $pageCount,
                'chain_root_hash'        => $rootHash,
                'ed25519_signature'      => $ultraSig,
                'public_key_fingerprint' => $pkFingerprint,
                'sealed_at'              => now(),
            ]
        );

        return $document->fresh(['official', 'signatures.official', 'encryption']);
    }

    /**
     * Mengekstrak dimensi (mm) dan hash SHA-256 deterministik untuk SETIAP halaman PDF.
     *
     * @return array{total_pages: int, dimensions: array<int, array{width: float, height: float}>, page_hashes: array<int, string>}
     */
    public function extractPageHashesAndDimensions(string $sourcePath): array
    {
        $probe = new Fpdi();
        $pageCount = $probe->setSourceFile($sourcePath);
        $dimensions = [];
        $pageHashes = [];

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $single = new Fpdi();
            $single->SetCompression(false);
            $single->setSourceFile($sourcePath);
            $tpl = $single->importPage($pageNo);
            $size = $single->getTemplateSize($tpl);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $single->AddPage($orientation, [$size['width'], $size['height']]);
            $single->SetMargins(0, 0, 0);
            $single->SetAutoPageBreak(false);
            $single->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);

            // Output ke memori & normalisasi timestamp agar hash 100% deterministik
            $rawPdf = $single->Output('S');
            $normalized = preg_replace('/\/CreationDate\s*\([^)]*\)/', '/CreationDate (D:00000000000000)', $rawPdf);

            $dimensions[$pageNo] = [
                'page'   => $pageNo,
                'width'  => round((float) $size['width'], 2),
                'height' => round((float) $size['height'], 2),
            ];
            $pageHashes[$pageNo] = hash('sha256', (string) $normalized);
        }

        return [
            'total_pages' => $pageCount,
            'dimensions'  => $dimensions,
            'page_hashes' => $pageHashes,
        ];
    }

    /**
     * Normalisasi input tanda tangan (mendukung multi-TTD atau fallback legacy 1-TTD).
     */
    private function normalizeSignatures(Document $document, ?array $signaturesInput, int $pageCount): array
    {
        if (!empty($signaturesInput)) {
            $normalized = [];
            foreach ($signaturesInput as $item) {
                $pageNum = max(1, min($pageCount, (int) ($item['page_number'] ?? $pageCount)));
                $normalized[] = [
                    'official_id'       => (int) ($item['official_id'] ?? $document->official_id),
                    'signed_by_user_id' => isset($item['signed_by_user_id']) ? (int) $item['signed_by_user_id'] : null,
                    'signer_label'      => isset($item['signer_label']) ? trim((string) $item['signer_label']) : null,
                    'page_number'       => $pageNum,
                    'pos_x'             => (float) ($item['pos_x'] ?? 20),
                    'pos_y'             => (float) ($item['pos_y'] ?? 20),
                    'qr_size'           => max(12.0, min(100.0, (float) ($item['qr_size'] ?? 30))),
                    'signature_uuid'    => $item['signature_uuid'] ?? null,
                    'signed_at'         => $item['signed_at'] ?? null,
                ];
            }
            return $normalized;
        }

        // Fallback ke signature tersimpan jika ada
        $existing = $document->signatures()->get();
        if ($existing->isNotEmpty()) {
            return $existing->map(fn (DocumentSignature $s) => [
                'official_id'  => $s->official_id,
                'signer_label' => $s->signer_label,
                'page_number'  => max(1, min($pageCount, $s->page_number)),
                'pos_x'        => $s->pos_x,
                'pos_y'        => $s->pos_y,
                'qr_size'      => $s->qr_size,
            ])->all();
        }

        // Fallback legacy 1 TTD di halaman terakhir
        return [[
            'official_id'  => (int) $document->official_id,
            'signer_label' => null,
            'page_number'  => $pageCount,
            'pos_x'        => (float) ($document->pos_x ?? 20),
            'pos_y'        => (float) ($document->pos_y ?? 20),
            'qr_size'      => (float) ($document->qr_size ?? 35),
        ]];
    }

    /**
     * Menempelkan QR Abadi (Ed25519 Offline-Verifiable) pada koordinat (pos_x, pos_y, qr_size).
     */
    private function stampEternalQrSignature(
        Fpdi $pdf,
        DocumentSignature $signature,
        array $eternal,
        float $pageWidth,
        float $pageHeight,
        string $tempDir,
        array &$tempFilesToClean
    ): void {
        $qrSize = (float) $signature->qr_size;
        $posX = max(0.0, min($pageWidth - $qrSize, (float) $signature->pos_x));
        $posY = max(0.0, min($pageHeight - $qrSize, (float) $signature->pos_y));

        $logoPath = public_path('logo-yota.png');
        $pngBinary = $this->eternalQr->generateQrPng(
            $eternal['qr_content'],
            600,
            file_exists($logoPath) ? $logoPath : null,
            'Q'
        );

        $tempQr = $tempDir . DIRECTORY_SEPARATOR . 'qr_' . $signature->signature_uuid . '.png';
        file_put_contents($tempQr, $pngBinary);
        $tempFilesToClean[] = $tempQr;

        // Tempel QR Code Abadi
        $pdf->Image($tempQr, $posX, $posY, $qrSize, $qrSize, 'PNG');

        // Micro-caption unik di bawah QR (jika masih muat di dalam halaman)
        $captionY = $posY + $qrSize + 0.6;
        if ($captionY + 3.0 < $pageHeight - 8.0) {
            $shortId = $eternal['payload']['id'] ?? strtoupper(substr($signature->signature_uuid, 0, 8));
            $labelText = $signature->signer_label
                ? mb_substr($signature->signer_label, 0, 22)
                : mb_substr($signature->official->name ?? 'YOTA E-SIGN', 0, 22);

            $pdf->SetFont('Courier', 'B', 5.2);
            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetXY(max(2, $posX - 6), $captionY);
            $pdf->Cell($qrSize + 12, 2.5, 'E-SIGN #' . substr($shortId, 0, 10) . ' | ' . $labelText, 0, 0, 'C');
        }
    }

    /**
     * Menempelkan Cryptographic Page-Lock Stamp + Micro-QR pada halaman sebelumnya (multi-halaman).
     * Mengunci setiap halaman secara kriptografis ke halaman berikutnya hingga TTD akhir.
     */
    private function stampPageLockSeal(
        Fpdi $pdf,
        Document $document,
        array $pageChainEntry,
        string $chainRootHash,
        int $totalPages,
        float $pageWidth,
        float $pageHeight,
        string $tempDir,
        array &$tempFilesToClean
    ): void {
        $bandHeight = 9.5;
        $bandY = $pageHeight - $bandHeight;
        $marginX = 8.0;

        // Garis tipis pemisah elegan di margin paling bawah
        $pdf->SetDrawColor(16, 185, 129); // Emerald-500
        $pdf->SetLineWidth(0.25);
        $pdf->Line($marginX, $bandY, $pageWidth - $marginX, $bandY);

        // Micro-QR Page Lock di pojok kanan bawah
        $microSize = 7.8;
        $microX = $pageWidth - $marginX - $microSize;
        $microY = $bandY + 0.9;

        $microPayload = $this->eternalQr->buildPageLockQrPayload(
            $document,
            $pageChainEntry,
            $chainRootHash,
            $totalPages
        );

        $microPng = $this->eternalQr->generateQrPng($microPayload, 220, null, 'M');
        $tempMicro = $tempDir . DIRECTORY_SEPARATOR . 'pl_' . $document->id . '_p' . $pageChainEntry['page'] . '.png';
        file_put_contents($tempMicro, $microPng);
        $tempFilesToClean[] = $tempMicro;

        $pdf->Image($tempMicro, $microX, $microY, $microSize, $microSize, 'PNG');

        // Teks Kunci Halaman Kriptografi (2 baris crisp, aman di area margin bawah)
        $textWidth = $microX - $marginX - 2.0;

        $pdf->SetFont('Courier', 'B', 6.2);
        $pdf->SetTextColor(6, 95, 70); // Emerald-800
        $pdf->SetXY($marginX, $bandY + 1.2);
        $line1 = sprintf(
            'CRYPTO PAGE LOCK [%d/%d] | KEY: %s | ED25519 SEALED',
            $pageChainEntry['page'],
            $totalPages,
            $pageChainEntry['lock_key']
        );
        $pdf->Cell($textWidth, 3.0, $line1, 0, 0, 'L');

        $pdf->SetFont('Courier', '', 5.4);
        $pdf->SetTextColor(100, 116, 139); // Slate-500
        $pdf->SetXY($marginX, $bandY + 4.5);
        $line2 = sprintf(
            'CHAIN: %s | PREV: %s | ROOT: %s | YOTA ADIWIDYA CENTER',
            strtoupper(substr($pageChainEntry['chain_hash'], 0, 16)),
            strtoupper(substr($pageChainEntry['prev_chain_hash'], 0, 12)),
            strtoupper(substr($chainRootHash, 0, 16))
        );
        $pdf->Cell($textWidth, 2.8, $line2, 0, 0, 'L');
    }

    /**
     * Footer Kriptografi Master untuk halaman tanda tangan akhir.
     */
    private function stampMasterFooter(
        Fpdi $pdf,
        string $chainRootHash,
        string $pkFingerprint,
        int $pageNo,
        int $totalPages,
        float $pageWidth,
        float $pageHeight
    ): void {
        $pdf->SetFont('Courier', '', 5.8);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(8, $pageHeight - 6.5);
        $footer = sprintf(
            'Digitally Signed (Ed25519 Eternal QR) by YOTA Adiwidya Center | HAL %d/%d | ROOT: %s | PK: %s',
            $pageNo,
            $totalPages,
            strtoupper(substr($chainRootHash, 0, 16)),
            $pkFingerprint
        );
        $pdf->Cell($pageWidth - 16, 3.5, $footer, 0, 0, 'C');
    }
}
