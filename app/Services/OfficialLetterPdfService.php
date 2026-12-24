<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;

/**
 * Service pembuat PDF Surat Resmi YOTA Adiwidya Center.
 * Menghasilkan PDF A4 super rapih dengan Kop Surat & Footer di setiap halaman,
 * lalu otomatis mengompresnya dengan PdfCompressionService.
 */
class OfficialLetterPdfService
{
    public function __construct(
        private readonly PdfCompressionService $compressor
    ) {}

    /**
     * Render HTML surat menjadi PDF binary.
     */
    public function renderPdfBinary(array $data): string
    {
        $logoDataUri = $this->getLogoDataUri();
        $borderDataUri = $this->getBorderDataUri();

        $viewData = [
            'city'           => trim((string) ($data['city'] ?? 'Bandung')),
            'formattedDate'  => $data['formatted_date'] ?? LetterTemplateLibrary::formatIndonesianDate(now()),
            'nomorSurat'     => trim((string) ($data['nomor_surat'] ?? '')),
            'lampiran'       => trim((string) ($data['lampiran'] ?? '-')),
            'perihal'        => trim((string) ($data['perihal'] ?? 'Surat Resmi')),
            'recipient'      => trim((string) ($data['recipient'] ?? '')),
            'recipientPlace' => trim((string) ($data['recipient_place'] ?? 'Di tempat')),
            'salutation'     => trim((string) ($data['salutation'] ?? 'Salam Inovasi dan Pengetahuan,')),
            'bodyHtml'       => $this->sanitizeBodyHtml((string) ($data['body_html'] ?? '')),
            'signerName'     => trim((string) ($data['signer_name'] ?? '')),
            'signerPosition' => trim((string) ($data['signer_position'] ?? '')),
            'logoDataUri'    => $logoDataUri,
            'borderDataUri'  => $borderDataUri,
        ];

        $html = view('pdf.official-letter', $viewData)->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Times New Roman');
        $options->set('dpi', 96);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Generate PDF surat, simpan ke storage/app/public/documents/originals,
     * dan jalankan kompresi wajib.
     *
     * @return array{
     *   relative_path: string,
     *   full_path: string,
     *   checksum: string,
     *   compression: array
     * }
     */
    public function generateAndStore(array $data): array
    {
        $pdfBinary = $this->renderPdfBinary($data);

        $slug = Str::slug(mb_substr((string) ($data['perihal'] ?? 'surat'), 0, 40));
        $fileName = 'surat_' . ($slug ?: 'yota') . '_' . time() . '_' . Str::random(5) . '.pdf';
        $relativePath = 'documents/originals/' . $fileName;
        $fullPath = storage_path('app/public/' . $relativePath);

        if (!is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0775, true);
        }

        file_put_contents($fullPath, $pdfBinary);
        $checksum = hash_file('sha256', $fullPath);

        // WAJIB kompresi agar ringan & hemat penyimpanan
        $compression = $this->compressor->compress($fullPath);

        return [
            'relative_path' => $relativePath,
            'full_path'     => $fullPath,
            'checksum'      => $checksum,
            'compression'   => $compression,
        ];
    }

    /**
     * Sanitasi HTML dari Rich Text Editor agar aman (bebas XSS/script) namun menjaga
     * formatting Word-like (bold, italic, underline, list, alignment, table, heading).
     */
    public function sanitizeBodyHtml(string $html): string
    {
        // Hapus tag berbahaya beserta isinya
        $clean = preg_replace('/<(script|style|iframe|object|embed|form|input|button)\b[^>]*>.*?<\/\1>/is', '', $html);
        $clean = preg_replace('/<(script|iframe|object|embed|link|meta)\b[^>]*\/?>/is', '', (string) $clean);

        // Hapus event handler on* dan javascript: URL
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $clean);
        $clean = preg_replace('/javascript\s*:/i', '', (string) $clean);

        // Izinkan hanya tag formatting dokumen yang aman
        $allowedTags = '<p><br><strong><b><em><i><u><s><sub><sup><ol><ul><li><h1><h2><h3><h4><blockquote><table><thead><tbody><tfoot><tr><th><td><span><div><hr>';
        $clean = strip_tags((string) $clean, $allowedTags);

        return trim($clean);
    }

    private function getLogoDataUri(): ?string
    {
        $logoPath = public_path('logo-yota.png');
        if (!file_exists($logoPath)) {
            return null;
        }
        $data = @file_get_contents($logoPath);
        if ($data === false) {
            return null;
        }
        return 'data:image/png;base64,' . base64_encode($data);
    }

    /**
     * Muat background Kop & Border resmi A4 (public/border surat yac.png).
     * Otomatis dioptimalkan ke 150 DPI JPEG (background putih) & dicache agar PDF ringan namun tetap tajam.
     */
    private function getBorderDataUri(): ?string
    {
        $sourcePath = public_path('border surat yac.png');
        if (!file_exists($sourcePath)) {
            return null;
        }

        if (extension_loaded('gd')) {
            $cacheDir = storage_path('app/temp_compress');
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0775, true);
            }
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'border_yac_150dpi.jpg';

            if (!file_exists($cacheFile) || filemtime($cacheFile) < filemtime($sourcePath)) {
                $src = @imagecreatefrompng($sourcePath);
                if ($src) {
                    $srcW = imagesx($src);
                    $srcH = imagesy($src);
                    $dstW = 1240; // A4 150 DPI
                    $dstH = 1754;

                    $dst = imagecreatetruecolor($dstW, $dstH);
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $white);
                    imagealphablending($dst, true);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

                    imagejpeg($dst, $cacheFile, 88);
                    imagedestroy($src);
                    imagedestroy($dst);
                }
            }

            if (file_exists($cacheFile)) {
                $bytes = @file_get_contents($cacheFile);
                if ($bytes !== false) {
                    return 'data:image/jpeg;base64,' . base64_encode($bytes);
                }
            }
        }

        $raw = @file_get_contents($sourcePath);
        return $raw !== false ? 'data:image/png;base64,' . base64_encode($raw) : null;
    }
}
