<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Services\PdfAttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentAttachmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $documents = Document::visibleTo($user)
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'letter_number', 'doc_type', 'status', 'created_at']);

        $selectedDocumentId = $request->integer('document_id') ?: null;
        $search = trim((string) $request->input('q', ''));

        if (! Schema::hasTable('document_attachments')) {
            $attachments = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
            $totalAttachments = 0;
            $connectedLettersCount = 0;
            $totalOriginalBytes = 0;
            $totalCompressedBytes = 0;
            $totalSavedBytes = 0;
            $totalSavedPercent = 0.0;

            return view('admin.attachments.index', compact(
                'documents',
                'attachments',
                'selectedDocumentId',
                'search',
                'totalAttachments',
                'connectedLettersCount',
                'totalOriginalBytes',
                'totalCompressedBytes',
                'totalSavedBytes',
                'totalSavedPercent'
            ))->with('error', 'Tabel lampiran belum dimigrasi di database server. Jalankan php artisan migrate --force di server adm.siyota.or.id.');
        }

        $query = DocumentAttachment::visibleTo($user)
            ->with(['document:id,title,letter_number,doc_type,status,verification_token,user_id', 'uploader:id,name,position']);

        if ($selectedDocumentId) {
            $query->where('document_id', $selectedDocumentId);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('original_filename', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('document', function ($docQ) use ($search) {
                        $docQ->where('title', 'like', "%{$search}%")
                            ->orWhere('letter_number', 'like', "%{$search}%");
                    });
            });
        }

        $attachments = $query->latest()->paginate(15)->withQueryString();

        // Statistik ringkas untuk ruang kerja user
        $allVisible = DocumentAttachment::visibleTo($user)->get([
            'document_id',
            'original_size_bytes',
            'compressed_size_bytes',
        ]);

        $totalAttachments = $allVisible->count();
        $connectedLettersCount = $allVisible->pluck('document_id')->unique()->count();
        $totalOriginalBytes = (int) $allVisible->sum('original_size_bytes');
        $totalCompressedBytes = (int) $allVisible->sum('compressed_size_bytes');
        $totalSavedBytes = max(0, $totalOriginalBytes - $totalCompressedBytes);
        $totalSavedPercent = $totalOriginalBytes > 0
            ? round(($totalSavedBytes / $totalOriginalBytes) * 100, 1)
            : 0.0;

        return view('admin.attachments.index', compact(
            'documents',
            'attachments',
            'selectedDocumentId',
            'search',
            'totalAttachments',
            'connectedLettersCount',
            'totalOriginalBytes',
            'totalCompressedBytes',
            'totalSavedBytes',
            'totalSavedPercent'
        ));
    }

    public function store(Request $request, PdfAttachmentService $attachmentService)
    {
        $validated = $request->validate([
            'document_id' => ['required', 'integer', 'exists:documents,id'],
            'title'       => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file'        => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'document_id.required' => 'Silakan pilih surat yang akan dihubungkan dengan lampiran ini.',
            'document_id.exists'   => 'Surat yang dipilih tidak ditemukan.',
            'title.required'       => 'Judul lampiran wajib diisi.',
            'title.min'            => 'Judul lampiran minimal 3 karakter.',
            'file.required'        => 'File PDF lampiran wajib diunggah.',
            'file.mimes'           => 'Hanya file PDF (.pdf) yang diperbolehkan untuk lampiran.',
            'file.mimetypes'       => 'Format file harus PDF (application/pdf).',
            'file.max'             => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $document = Document::findOrFail($validated['document_id']);

        if (!$document->canBeSignedBy($request->user())) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin menambahkan lampiran pada surat ini.');
        }

        try {
            $attachment = $attachmentService->storeAndSeal(
                $document,
                $request->file('file'),
                $validated['title'],
                $validated['description'] ?? null,
                $request->user()->id
            );

            $savedPct = $attachment->compression_savings_percent;
            $sizeInfo = sprintf(
                '%s → %s%s',
                DocumentAttachment::formatBytes($attachment->original_size_bytes),
                DocumentAttachment::formatBytes($attachment->compressed_size_bytes),
                $savedPct > 0 ? " (hemat {$savedPct}%)" : ' (optimal)'
            );

            $redirectParams = $request->boolean('keep_filter') ? ['document_id' => $document->id] : [];

            return redirect()
                ->route('attachments.index', $redirectParams)
                ->with('success', "Lampiran \"{$attachment->title}\" berhasil diunggah ke surat \"{$document->title}\", dikompres ({$sizeInfo}), & disegel kriptografi Ed25519.");
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal memproses lampiran PDF: ' . $e->getMessage());
        }
    }

    public function download(Request $request, DocumentAttachment $attachment)
    {
        $user = $request->user();
        $canView = DocumentAttachment::visibleTo($user)->whereKey($attachment->id)->exists();

        if (!$canView) {
            abort(403, 'Akses ditolak.');
        }

        $fullPath = storage_path('app/public/' . $attachment->file_path);
        if (!file_exists($fullPath)) {
            abort(404, 'File lampiran tidak ditemukan di server.');
        }

        return response()->download($fullPath, $attachment->download_file_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function destroy(Request $request, DocumentAttachment $attachment)
    {
        if (!$attachment->canBeManagedBy($request->user())) {
            abort(403, 'Akses ditolak: Anda tidak berhak menghapus lampiran ini.');
        }

        if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $title = $attachment->title;
        $attachment->delete();

        return back()->with('success', "Lampiran \"{$title}\" berhasil dihapus.");
    }
}
