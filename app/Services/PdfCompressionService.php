<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;

/**
 * Mandatory PDF Compression Service.
 *
 * Setiap dokumen PDF yang masuk WAJIB melalui proses kompresi agar ringan & hemat penyimpanan:
 * - Tier 1: Ghostscript (jika terpasang di server) -> kompresi gambar 150 DPI, subset font, normalisasi PDF 1.4.
 * - Tier 2: Pure PHP Stream Optimizer + FPDI FlateDecode Level 9 (selalu berjalan di Windows & Linux tanpa binary eksternal).
 */
class PdfCompressionService
{
    /**
     * Kompres file PDF secara in-place (atau ke destinationPath).
     *
     * @return array{
     *   original_size: int,
     *   compressed_size: int,
     *   saved_bytes: int,
     *   saved_percent: float,
     *   method: string,
     *   total_pages: int
     * }
     */
    public function compress(string $sourcePath, ?string $destinationPath = null): array
    {
        $destinationPath = $destinationPath ?? $sourcePath;
        $originalSize = file_exists($sourcePath) ? (int) filesize($sourcePath) : 0;

        if ($originalSize === 0) {
            throw new \RuntimeException("File PDF kosong atau tidak ditemukan: {$sourcePath}");
        }

        $tempDir = storage_path('app/temp_compress');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $bestFile = $sourcePath;
        $bestSize = $originalSize;
        $method = 'original-optimal';

        // TIER 1: Ghostscript (optimal untuk PDF berisi gambar/scan & normalisasi PDF 1.5+ -> 1.4)
        $gsBinary = $this->findGhostscriptBinary();
        $gsOutput = $tempDir . DIRECTORY_SEPARATOR . 'gs_' . uniqid() . '.pdf';

        if ($gsBinary !== null) {
            if ($this->runGhostscript($gsBinary, $sourcePath, $gsOutput)) {
                $gsSize = (int) filesize($gsOutput);
                if ($gsSize > 0 && $this->isReadableByFpdi($gsOutput)) {
                    // Selalu pakai hasil GS jika lebih kecil ATAU jika file asli tidak terbaca FPDI (PDF 1.5+ compressed xref)
                    if ($gsSize < $bestSize || !$this->isReadableByFpdi($sourcePath)) {
                        $bestFile = $gsOutput;
                        $bestSize = $gsSize;
                        $method = 'ghostscript-ebook';
                    }
                }
            }
        }

        // TIER 2: Pure PHP Stream Recompression (FlateDecode level 9) + FPDI Clean Rebuild
        $phpStreamOutput = $tempDir . DIRECTORY_SEPARATOR . 'php_stream_' . uniqid() . '.pdf';
        if ($this->compressPdfStreamsPurePhp($bestFile, $phpStreamOutput)) {
            $streamSize = (int) filesize($phpStreamOutput);
            if ($streamSize > 0 && $streamSize < $bestSize && $this->isReadableByFpdi($phpStreamOutput)) {
                $bestFile = $phpStreamOutput;
                $bestSize = $streamSize;
                $method = ($method === 'original-optimal') ? 'php-zlib-stream-l9' : $method . '+php-zlib';
            }
        }

        $fpdiOutput = $tempDir . DIRECTORY_SEPARATOR . 'fpdi_' . uniqid() . '.pdf';
        if ($this->rebuildWithFpdiCompression($bestFile, $fpdiOutput)) {
            $fpdiSize = (int) filesize($fpdiOutput);
            if ($fpdiSize > 0 && $fpdiSize < $bestSize && $this->isReadableByFpdi($fpdiOutput)) {
                $bestFile = $fpdiOutput;
                $bestSize = $fpdiSize;
                $method = ($method === 'original-optimal') ? 'fpdi-flate-rebuild' : $method . '+fpdi';
            }
        }

        // Salin hasil terbaik ke tujuan akhir
        if ($bestFile !== $destinationPath) {
            if (!is_dir(dirname($destinationPath))) {
                mkdir(dirname($destinationPath), 0775, true);
            }
            copy($bestFile, $destinationPath);
        }

        // Bersihkan file temp
        foreach ([$gsOutput, $phpStreamOutput, $fpdiOutput] as $tmp) {
            if (file_exists($tmp)) {
                @unlink($tmp);
            }
        }

        $finalSize = (int) filesize($destinationPath);
        $savedBytes = max(0, $originalSize - $finalSize);
        $savedPercent = $originalSize > 0 ? round(($savedBytes / $originalSize) * 100, 1) : 0.0;
        $totalPages = $this->countPagesSafe($destinationPath);

        return [
            'original_size'   => $originalSize,
            'compressed_size' => $finalSize,
            'saved_bytes'     => $savedBytes,
            'saved_percent'   => $savedPercent,
            'method'          => $method,
            'total_pages'     => $totalPages,
        ];
    }

    /**
     * Mendeteksi binary Ghostscript yang tersedia di server (Linux/Windows).
     * Aman pada shared hosting yang menonaktifkan exec()/shell_exec().
     */
    private function findGhostscriptBinary(): ?string
    {
        // Jika exec() dinonaktifkan di php.ini (shared hosting), langsung skip Ghostscript & pakai Pure PHP Tier 2
        if (!function_exists('exec')) {
            return null;
        }

        $configured = env('GHOSTSCRIPT_PATH');
        if (!empty($configured) && @is_executable($configured)) {
            return $configured;
        }

        // Cek path standar Linux tanpa perlu shell_exec()
        if (PHP_OS_FAMILY !== 'Windows') {
            foreach (['/usr/bin/gs', '/usr/local/bin/gs'] as $path) {
                if (@is_executable($path)) {
                    return $path;
                }
            }
        }

        if (!function_exists('shell_exec')) {
            return null;
        }

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['gswin64c', 'gswin32c', 'gs']
            : ['gs'];

        foreach ($candidates as $cmd) {
            $check = PHP_OS_FAMILY === 'Windows'
                ? @shell_exec("where {$cmd} 2>NUL")
                : @shell_exec("which {$cmd} 2>/dev/null");

            if (!empty(trim((string) $check))) {
                return trim(explode("\n", trim((string) $check))[0]);
            }
        }

        return null;
    }

    /**
     * Menjalankan Ghostscript untuk kompresi agresif namun tajam (/ebook, 150 DPI, PDF 1.4).
     */
    private function runGhostscript(string $gsBinary, string $input, string $output): bool
    {
        if (!function_exists('exec')) {
            return false;
        }

        try {
            $cmd = sprintf(
                '%s -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH ' .
                '-dCompressFonts=true -dSubsetFonts=true -dColorImageDownsampleType=/Bicubic ' .
                '-dColorImageResolution=150 -dGrayImageResolution=150 -dMonoImageResolution=150 ' .
                '-sOutputFile=%s %s 2>&1',
                escapeshellarg($gsBinary),
                escapeshellarg($output),
                escapeshellarg($input)
            );

            $exitCode = 1;
            $out = [];
            @exec($cmd, $out, $exitCode);

            return $exitCode === 0 && file_exists($output) && filesize($output) > 0;
        } catch (\Throwable $e) {
            Log::warning('Ghostscript compression failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Re-kompresi stream PDF secara murni dengan PHP zlib level 9.
     * - Mengkompresi stream yang BELUM memiliki /Filter (uncompressed) menjadi /FlateDecode level 9.
     * - Mengoptimalkan stream /FlateDecode yang belum terkompresi maksimal.
     * - Membangun ulang tabel xref PDF agar 100% valid.
     */
    private function compressPdfStreamsPurePhp(string $input, string $output): bool
    {
        try {
            if (!function_exists('gzcompress') || !function_exists('gzuncompress')) {
                return false;
            }

            $data = @file_get_contents($input);
            if ($data === false || !str_starts_with($data, '%PDF-')) {
                return false;
            }

            // Hanya optimalkan PDF dengan xref klasik (bukan xref stream PDF 1.5+)
            if (!str_contains($data, "\nxref") && !str_contains($data, "\r\nxref")) {
                return false;
            }

            $changed = false;

            // 1. Kompresi stream yang belum punya /Filter sama sekali
            $optimized = preg_replace_callback(
                '/(<<(?:(?!>>).)*?\/Length\s+)(\d+)((?:(?!>>).)*?>>)(\r?\nstream\r?\n)(.*?)(\r?\nendstream)/s',
                function ($matches) use (&$changed) {
                    $dictStart = $matches[1];
                    $origLen   = (int) $matches[2];
                    $dictEnd   = $matches[3];
                    $streamSep = $matches[4];
                    $rawStream = $matches[5];
                    $endSep    = $matches[6];

                    $fullDict = $dictStart . $origLen . $dictEnd;

                    // Case A: Belum ada /Filter -> kompres dengan FlateDecode level 9
                    if (!preg_match('/\/Filter\b/', $fullDict)) {
                        $compressed = @gzcompress($rawStream, 9);
                        if ($compressed !== false && strlen($compressed) + 22 < strlen($rawStream)) {
                            $changed = true;
                            $newDictEnd = preg_replace('/>>$/', ' /Filter /FlateDecode>>', $dictEnd);
                            return $dictStart . strlen($compressed) . $newDictEnd . $streamSep . $compressed . $endSep;
                        }
                        return $matches[0];
                    }

                    // Case B: Sudah /FlateDecode tunggal -> coba recompress level 9
                    if (preg_match('/\/Filter\s*\/FlateDecode\b/', $fullDict) && !preg_match('/\/Filter\s*\[/', $fullDict)) {
                        $uncompressed = @gzuncompress($rawStream);
                        if ($uncompressed === false) {
                            return $matches[0];
                        }
                        $recompressed = @gzcompress($uncompressed, 9);
                        if ($recompressed !== false && strlen($recompressed) < strlen($rawStream)) {
                            $changed = true;
                            return $dictStart . strlen($recompressed) . $dictEnd . $streamSep . $recompressed . $endSep;
                        }
                    }

                    return $matches[0];
                },
                $data
            );

            if (!$changed || $optimized === null) {
                return false;
            }

            // 2. Bangun ulang tabel xref agar semua byte offset objek 100% akurat
            $rebuilt = $this->rebuildClassicXref($optimized);
            if ($rebuilt === null) {
                return false;
            }

            file_put_contents($output, $rebuilt);
            return file_exists($output) && filesize($output) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Membangun ulang tabel xref & startxref untuk PDF klasik setelah panjang stream berubah.
     */
    private function rebuildClassicXref(string $pdfData): ?string
    {
        $xrefPos = strrpos($pdfData, "\nxref");
        $eol = "\n";
        if ($xrefPos === false) {
            $xrefPos = strrpos($pdfData, "\r\nxref");
            $eol = "\r\n";
        }
        if ($xrefPos === false) {
            return null;
        }

        $body = substr($pdfData, 0, $xrefPos + strlen($eol));
        $trailerPart = substr($pdfData, $xrefPos);

        if (!preg_match('/trailer\s*(<<.*?>>)/s', $trailerPart, $tMatch)) {
            return null;
        }
        $trailerDict = $tMatch[1];

        // Temukan semua posisi byte objek "N 0 obj"
        preg_match_all('/(?:^|\r?\n)(\d+)\s+(\d+)\s+obj\b/', $body, $matches, PREG_OFFSET_CAPTURE);
        if (empty($matches[1])) {
            return null;
        }

        $offsets = [];
        $maxObj = 0;
        foreach ($matches[1] as $idx => $objMatch) {
            $objNum = (int) $objMatch[0];
            $genNum = (int) $matches[2][$idx][0];
            $pos = (int) $objMatch[1];
            $offsets[$objNum] = [$pos, $genNum];
            if ($objNum > $maxObj) {
                $maxObj = $objNum;
            }
        }

        $newXrefOffset = strlen($body);
        $size = $maxObj + 1;
        $xref = "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            if (isset($offsets[$i])) {
                $xref .= sprintf("%010d %05d n \n", $offsets[$i][0], $offsets[$i][1]);
            } else {
                $xref .= "0000000000 65535 f \n";
            }
        }

        // Update /Size di trailer jika perlu
        $trailerDict = preg_replace('/\/Size\s+\d+/', '/Size ' . $size, $trailerDict);

        return $body . $xref . "trailer\n" . $trailerDict . "\nstartxref\n" . $newXrefOffset . "\n%%EOF\n";
    }

    /**
     * Rebuild dokumen melalui FPDI dengan SetCompression(true) untuk menghapus bloat / incremental saves.
     */
    private function rebuildWithFpdiCompression(string $input, string $output): bool
    {
        try {
            $pdf = new Fpdi();
            $pdf->SetCompression(true);
            $pageCount = $pdf->setSourceFile($input);

            for ($i = 1; $i <= $pageCount; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->SetMargins(0, 0, 0);
                $pdf->SetAutoPageBreak(false);
                $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);
            }

            $pdf->Output($output, 'F');
            return file_exists($output) && filesize($output) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function isReadableByFpdi(string $path): bool
    {
        try {
            $pdf = new Fpdi();
            $count = $pdf->setSourceFile($path);
            return $count > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function countPagesSafe(string $path): int
    {
        try {
            $pdf = new Fpdi();
            return (int) $pdf->setSourceFile($path);
        } catch (\Throwable $e) {
            return 1;
        }
    }
}
