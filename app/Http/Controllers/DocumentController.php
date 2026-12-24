<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Official;
use App\Services\PdfCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function create()
    {
        $officials = Official::all();
        return view('admin.documents.create', compact('officials'));
    }

    public function store(Request $request, PdfCompressionService $compressor)
    {
        // 1. Validasi Input
        $request->validate([
            'title'       => 'required|min:5|max:255',
            'official_id' => 'required|exists:officials,id',
            'doc_type'    => 'required',
            'file'        => 'required|file|mimetypes:application/pdf,application/x-pdf|max:20480',
        ]);

        try {
            $file = $request->file('file');

            // 2. Proteksi Duplikasi (Checksum file mentah sebelum kompresi)
            $checksum = hash_file('sha256', $file->getRealPath());
            $existing = Document::where('checksum', $checksum)->first();

            if ($existing) {
                return back()->withInput()->with('error', "File ini identik dengan dokumen '{$existing->title}' yang sudah ada!");
            }

            // 3. Simpan File Asli ke storage/app/public/documents/originals
            $path = $file->store('documents/originals', 'public');
            $fullPath = storage_path('app/public/' . $path);

            // 4. WAJIB KOMPRESI PDF agar ringan & hemat penyimpanan
            $compression = $compressor->compress($fullPath);

            // 5. Buat Database Record (terikat ke user_id untuk isolasi ruang kerja)
            $doc = Document::create([
                'user_id'               => $request->user()?->id,
                'official_id'           => $request->official_id,
                'title'                 => $request->title,
                'doc_type'              => $request->doc_type,
                'original_file_path'    => $path,
                'checksum'              => $checksum,
                'verification_token'    => (string) Str::uuid(),
                'status'                => 'pending',
                'pos_x'                 => 140,
                'pos_y'                 => 200,
                'qr_size'               => 35,
                'total_pages'           => $compression['total_pages'],
                'original_size_bytes'   => $compression['original_size'],
                'compressed_size_bytes' => $compression['compressed_size'],
            ]);

            $savedInfo = $compression['saved_percent'] > 0
                ? " (Terkompresi {$compression['saved_percent']}%, {$compression['total_pages']} halaman)"
                : " ({$compression['total_pages']} halaman, ukuran optimal)";

            // 6. Redirect ke Multi-Page & Multi-TTD Editor
            return redirect()->route('pdf.editor', $doc->id)
                ->with('success', 'Dokumen berhasil diunggah & dikompresi' . $savedInfo . '. Silakan atur posisi E-TTD.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses dokumen: ' . $e->getMessage());
        }
    }
}
