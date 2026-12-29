<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Throwable;

class MediaCompressorService
{
    public const MAX_DIMENSION = 1400;

    public const JPEG_QUALITY = 60;

    public const WEBP_QUALITY = 62;

    public function compressUploadedFile(UploadedFile $file): void
    {
        if (! $file->isValid() || ! function_exists('imagecreatefromstring')) {
            return;
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? ''));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return;
        }

        $path = $file->getRealPath();
        if (! $path || ! is_file($path) || ! is_writable($path)) {
            return;
        }

        $this->compressFileInPlace($path, $ext);
    }

    public function compressFileInPlace(string $path, ?string $ext = null): bool
    {
        try {
            $ext = strtolower($ext ?: pathinfo($path, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return false;
            }

            $origSize = @filesize($path);
            if (! $origSize || $origSize < 15_000) {
                return false; // File sudah sangat ringan (<15 KB)
            }

            $raw = @file_get_contents($path);
            if ($raw === false) {
                return false;
            }

            $src = @imagecreatefromstring($raw);
            if (! $src) {
                return false;
            }

            // Auto-orient EXIF untuk JPEG dari kamera HP
            if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $src = imagerotate($src, 180, 0);
                } elseif ($orientation === 6) {
                    $src = imagerotate($src, -90, 0);
                } elseif ($orientation === 8) {
                    $src = imagerotate($src, 90, 0);
                }
            }

            $origW = imagesx($src);
            $origH = imagesy($src);
            $maxDim = max($origW, $origH);

            $dst = $src;
            if ($maxDim > self::MAX_DIMENSION) {
                $ratio = self::MAX_DIMENSION / $maxDim;
                $newW = max(1, (int) round($origW * $ratio));
                $newH = max(1, (int) round($origH * $ratio));

                $resized = imagecreatetruecolor($newW, $newH);
                if ($ext === 'png' || $ext === 'webp') {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                    imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
                }
                imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($src);
                $dst = $resized;
            }

            $tmp = $path.'.opt.tmp';
            $saved = false;

            if (in_array($ext, ['jpg', 'jpeg'], true)) {
                imageinterlace($dst, true);
                $saved = @imagejpeg($dst, $tmp, self::JPEG_QUALITY);
            } elseif ($ext === 'png') {
                // Palette quantization (256 warna) untuk kompresi PNG super ringan hingga ~80%
                imagetruecolortopalette($dst, true, 256);
                imagesavealpha($dst, true);
                $saved = @imagepng($dst, $tmp, 9);
            } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                $saved = @imagewebp($dst, $tmp, self::WEBP_QUALITY);
            }

            imagedestroy($dst);

            if (! $saved || ! is_file($tmp)) {
                @unlink($tmp);

                return false;
            }

            $newSize = @filesize($tmp);
            if ($newSize && $newSize < $origSize) {
                @rename($tmp, $path);
                clearstatcache(true, $path);

                return true;
            }

            @unlink($tmp);

            return false;
        } catch (Throwable) {
            return false;
        }
    }
}
