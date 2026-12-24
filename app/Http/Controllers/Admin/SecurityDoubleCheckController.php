<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentEncryption;
use App\Services\PdfSignatureService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SecurityDoubleCheckController extends Controller
{
    public function show(Document $document)
    {
        abort_unless($document->isOwnedByOrAdmin(auth()->user()), 403, 'Akses ditolak: dokumen ini milik pengguna lain.');

        // Izinkan masuk jika statusnya signed atau ultra_secret
        if (!in_array($document->status, ['signed', 'ultra_secret'])) {
            return redirect()->route('admin.arsip')->with('error', 'Dokumen belum melalui tahap penyegelan awal.');
        }

        return view('admin.documents.double-check', compact('document'));
    }

    public function verifyAndWatermark(Request $request, Document $document)
    {
        abort_unless($document->isOwnedByOrAdmin($request->user()), 403, 'Akses ditolak: dokumen ini milik pengguna lain.');

        $request->validate([
            'reupload_file' => 'nullable|file|mimetypes:application/pdf|max:20480',
            'source_mode'   => 'required|in:upload,system'
        ]);

        // Gunakan Database Transaction agar data konsisten
        return DB::transaction(function () use ($request, $document) {
            try {
                $service = app(PdfSignatureService::class);
                $tempInternalPath = null;

                if ($request->source_mode === 'upload') {
                    if (!$request->hasFile('reupload_file')) {
                        return back()->with('error', 'Silakan pilih file PDF untuk diupload.');
                    }

                    $file = $request->file('reupload_file');
                    $uploadedHash = hash_file('sha256', $file->getRealPath());

                    // Ambil data enkripsi tahap 1
                    $encryption = DocumentEncryption::where('document_id', $document->id)->first();

                    // VALIDASI KRITIS: Cek apakah file yang diupload sama dengan hasil Tahap 1
                    if (!$encryption || $uploadedHash !== $encryption->sealed_hash) {
                        return back()->with('error', 'GAGAL! Integritas file tidak cocok. Gunakan file hasil Tahap 1 yang belum dimodifikasi.');
                    }

                    // Pindahkan ke folder temp sementara agar Service bisa membaca path lokal secara stabil
                    $tempInternalPath = $file->storeAs('temp', 'verify_' . time() . '.pdf', 'public');
                    $targetPath = Storage::disk('public')->path($tempInternalPath);

                } else {
                    // MODE SYSTEM: Ambil langsung dari storage
                    if (!$document->signed_file_path || !Storage::disk('public')->exists($document->signed_file_path)) {
                        return back()->with('error', 'File di server tidak ditemukan. Silakan upload manual.');
                    }
                    $targetPath = Storage::disk('public')->path($document->signed_file_path);
                }

                // EKSEKUSI SERVICE (Proses Watermarking & Update Database)
                $service->applyKriptografiWatermark($document, $targetPath);

                // Hapus file temp jika tadi menggunakan mode upload
                if ($tempInternalPath) {
                    Storage::disk('public')->delete($tempInternalPath);
                }

                return redirect()->route('admin.arsip')->with('success', 'PROTEKSI BERLAPIS BERHASIL! Status: ULTRA SECRET.');

            } catch (\Exception $e) {
                Log::error("SecurityDoubleCheck Error: " . $e->getMessage());
                return back()->with('error', 'Sistem Gagal: ' . $e->getMessage());
            }
        });
    }
}
