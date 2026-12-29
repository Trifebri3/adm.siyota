<?php

namespace App\Http\Middleware;

use App\Services\MediaCompressorService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class CompressUploadedMedia
{
    public function __construct(private readonly MediaCompressorService $compressor) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true) && $request->files->count() > 0) {
            $this->processFiles($request->allFiles());
        }

        return $next($request);
    }

    private function processFiles(array $files): void
    {
        foreach ($files as $file) {
            if (is_array($file)) {
                $this->processFiles($file);
            } elseif ($file instanceof UploadedFile) {
                $this->compressor->compressUploadedFile($file);
            }
        }
    }
}
