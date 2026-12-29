<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Official;
use App\Services\PdfCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function create()
    {
        $user = auth()->user();
        $officials = Official::orderBy('name')->get();

        // Pastikan selalu ada minimal 1 pejabat penandatangan agar form Upload PDF selalu dapat dipakai
        if ($officials->isEmpty() && $user) {
            Official::create([
                'user_id'  => $user->id,
                'name'     => $user->name,
                'position' => $user->position ?: 'Pejabat Berwenang',
            ]);
            $officials = Official::orderBy('name')->get();
        }

        $myOfficial = $user ? $officials->firstWhere('user_id', $user->id) : null;

        return view('admin.documents.create', compact('officials', 'myOfficial'));
    }

    public function store(Request $request, PdfCompressionService $compressor)
    {
        // 1. Validasi Input (dukung berbagai MIME PDF dari browser desktop & mobile)
        $request->validate([
            'title'       => 'required|string|min:3|max:255',
            'official_id' => 'required|exists:officials,id',
            'doc_type'    => 'required|string|max:100',
            'file'        => 'required|file|mimes:pdf|max:20480',
        ], [
            'title.required'       => 'Judul dokumen wajib diisi.',
            'title.min'            => 'Judul dokumen minimal 3 karakter.',
            'official_id.required' => 'Silakan pilih pejabat penandatangan.',
            'doc_type.required'    => 'Silakan pilih jenis dokumen.',
            'file.required'        => 'File PDF wajib dipilih.',
            'file.mimes'           => 'Format file harus berupa PDF (.pdf).',
            'file.max'             => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        try {
            $file = $request->file('file');
            $realPath = $file->getRealPath();

            // Validasi magic bytes PDF (%PDF-)
            $header = $realPath ? @file_get_contents($realPath, false, null, 0, 5) : '';
            if ($header !== '%PDF-') {
                return back()->withInput()->with('error', 'File yang dipilih bukan dokumen PDF yang valid.');
            }

            // 2. Proteksi Duplikasi (Checksum file mentah sebelum kompresi)
            $checksum = hash_file('sha256', $realPath);
            $existing = Document::where('checksum', $checksum)->first();

            if ($existing) {
                return back()->withInput()->with('error', "File ini identik dengan dokumen '{$existing->title}' yang sudah ada di arsip!");
            }

            // 3. Simpan File Asli ke storage/app/public/documents/originals
            $dir = storage_path('app/public/documents/originals');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            $path = $file->store('documents/originals', 'public');
            $fullPath = storage_path('app/public/' . $path);

            // 4. Kompresi PDF agar ringan & hemat penyimpanan (non-fatal jika kompresi dilewati)
            $fileSize = file_exists($fullPath) ? (int) filesize($fullPath) : 0;
            $compression = [
                'total_pages'     => 1,
                'original_size'   => $fileSize,
                'compressed_size' => $fileSize,
                'saved_percent'   => 0.0,
            ];

            try {
                $compression = $compressor->compress($fullPath);
            } catch (\Throwable $ce) {
                Log::warning('PDF compression fallback on upload', ['error' => $ce->getMessage()]);
                $compression['total_pages'] = $compressor->countPagesSafe($fullPath);
            }

            // 5. Buat Database Record (terikat ke user_id untuk isolasi ruang kerja)
            $doc = Document::create([
                'user_id'               => $request->user()?->id,
                'official_id'           => $request->official_id,
                'title'                 => trim($request->title),
                'doc_type'              => $request->doc_type,
                'original_file_path'    => $path,
                'checksum'              => $checksum,
                'verification_token'    => (string) Str::uuid(),
                'status'                => 'pending',
                'pos_x'                 => 140,
                'pos_y'                 => 200,
                'qr_size'               => 35,
                'total_pages'           => max(1, (int) ($compression['total_pages'] ?? 1)),
                'original_size_bytes'   => (int) ($compression['original_size'] ?? $fileSize),
                'compressed_size_bytes' => (int) ($compression['compressed_size'] ?? $fileSize),
            ]);

            $savedInfo = ($compression['saved_percent'] ?? 0) > 0
                ? " (Terkompresi {$compression['saved_percent']}%, {$doc->total_pages} halaman)"
                : " ({$doc->total_pages} halaman, ukuran optimal)";

            // 6. Redirect ke Multi-Page & Multi-TTD Editor
            return redirect()->route('pdf.editor', $doc->id)
                ->with('success', 'Dokumen berhasil diunggah & dikompresi' . $savedInfo . '. Silakan atur posisi E-TTD.');

        } catch (\Throwable $e) {
            Log::error('Upload PDF gagal', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Gagal memproses dokumen PDF: ' . $e->getMessage());
        }
    }
}
