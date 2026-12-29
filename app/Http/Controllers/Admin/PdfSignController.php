<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DocumentCoSignInviteMail;
use App\Models\Document;
use App\Models\DocumentCollaborator;
use App\Models\Official;
use App\Models\User;
use App\Services\PdfSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use setasign\Fpdi\Fpdi;

class PdfSignController extends Controller
{
    /**
     * Stream file PDF asli langsung untuk PDF.js Editor (aman, terautentikasi, bebas masalah symlink/CORS).
     */
    public function streamSource($id)
    {
        $document = Document::findOrFail($id);
        abort_unless($document->canBeSignedBy(auth()->user()), 403);

        $path = storage_path('app/public/' . $document->original_file_path);
        abort_unless(file_exists($path), 404, 'File PDF tidak ditemukan.');

        return response()->file($path, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="document-' . $document->id . '.pdf"',
            'Cache-Control'       => 'private, max-age=300',
        ]);
    }

    public function edit($id)
    {
        $user = auth()->user();
        $document = Document::findOrFail($id);
        abort_unless($document->canBeSignedBy($user), 403, 'Akses ditolak: Anda tidak memiliki izin TTD pada dokumen ini.');

        $document->load(['official', 'signatures.official', 'collaborators.user']);

        $path = storage_path('app/public/' . $document->original_file_path);
        if (!file_exists($path)) {
            return redirect()->route('admin.arsip')->with('error', 'File PDF asli tidak ditemukan di storage.');
        }

        // Auto-detect dimensi asli SEMUA halaman (dengan fallback aman bila PDF 1.5+ terkompresi)
        $pages = [];
        $pageCount = 1;
        try {
            $pdf = new Fpdi();
            $pageCount = max(1, (int) $pdf->setSourceFile($path));

            for ($p = 1; $p <= $pageCount; $p++) {
                $tpl = $pdf->importPage($p);
                $size = $pdf->getTemplateSize($tpl);
                $pages[] = [
                    'page'   => $p,
                    'width'  => round((float) $size['width'], 2),
                    'height' => round((float) $size['height'], 2),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('FPDI page dimension fallback', ['document_id' => $document->id, 'error' => $e->getMessage()]);
            $pageCount = max(1, (int) ($document->total_pages ?? 1));
            for ($p = 1; $p <= $pageCount; $p++) {
                $pages[] = ['page' => $p, 'width' => 210.0, 'height' => 297.0];
            }
        }

        // Pastikan user yang sedang login punya profil Official jika ia adalah kolaborator
        $myOfficial = Official::where('user_id', $user->id)->first();
        if (!$myOfficial && !$document->isOwnedByOrAdmin($user)) {
            $myOfficial = Official::create([
                'user_id'  => $user->id,
                'name'     => $user->name,
                'position' => $user->position ?? 'Pejabat Penandatangan',
            ]);
        }

        $officials = Official::orderBy('name')->get(['id', 'name', 'position', 'user_id']);
        $isOwnerOrAdmin = $document->isOwnedByOrAdmin($user);
        $myCollaborator = $document->collaborators->firstWhere('user_id', $user->id);

        // Siapkan daftar TTD awal (tandai locked = true untuk TTD milik user lain jika bukan Owner/Admin)
        $existingSignatures = $document->signatures->map(function ($s) use ($user, $isOwnerOrAdmin) {
            $isLocked = !$isOwnerOrAdmin && ((int) $s->signed_by_user_id !== (int) $user->id);
            return [
                'official_id'       => $s->official_id,
                'signed_by_user_id' => $s->signed_by_user_id,
                'signer_label'      => $s->signer_label ?? '',
                'page_number'       => $s->page_number,
                'pos_x'             => round((float) $s->pos_x, 2),
                'pos_y'             => round((float) $s->pos_y, 2),
                'qr_size'           => round((float) $s->qr_size, 2),
                'locked'            => $isLocked,
            ];
        })->values()->all();

        $lastPage = $pages[$pageCount - 1];

        if (empty($existingSignatures)) {
            $defaultSize = min(40, max(20, (float) ($document->qr_size ?? 35)));
            $existingSignatures = [[
                'official_id'       => $myOfficial?->id ?? $document->official_id,
                'signed_by_user_id' => $user->id,
                'signer_label'      => $myCollaborator?->signer_label ?: '',
                'page_number'       => $pageCount,
                'pos_x'             => min($lastPage['width'] - $defaultSize - 10, max(10, (float) ($document->pos_x ?? 140))),
                'pos_y'             => min($lastPage['height'] - $defaultSize - 15, max(10, (float) ($document->pos_y ?? 200))),
                'qr_size'           => $defaultSize,
                'locked'            => false,
            ]];
        } elseif (!$isOwnerOrAdmin) {
            // Jika kolaborator masuk dan belum punya TTD sendiri di dokumen ini, otomatis tambahkan slot TTD miliknya
            $hasOwnSig = collect($existingSignatures)->contains(fn ($s) => !$s['locked']);
            if (!$hasOwnSig) {
                $existingSignatures[] = [
                    'official_id'       => $myOfficial?->id ?? $document->official_id,
                    'signed_by_user_id' => $user->id,
                    'signer_label'      => $myCollaborator?->signer_label ?: ($user->position ?: $user->name),
                    'page_number'       => $pageCount,
                    'pos_x'             => max(15, min($lastPage['width'] - 45, 30)),
                    'pos_y'             => max(15, min($lastPage['height'] - 50, 200)),
                    'qr_size'           => 35,
                    'locked'            => false,
                ];
            }
        }

        // Daftar user terdaftar aktif yang dapat diundang TTD bersama (hanya ditampilkan ke Owner/Admin)
        $alreadyInvitedIds = $document->collaborators->pluck('user_id')->all();
        $excludeIds = array_filter(array_merge([$document->user_id], $alreadyInvitedIds));

        $invitableUsers = $isOwnerOrAdmin
            ? User::where('is_active', true)
                ->whereNotIn('id', $excludeIds)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'position', 'role'])
            : collect();

        return view('admin.pdf.editor', [
            'document'           => $document,
            'pages'              => $pages,
            'totalPages'         => $pageCount,
            'width'              => $pages[0]['width'],
            'height'             => $pages[0]['height'],
            'officials'          => $officials,
            'existingSignatures' => $existingSignatures,
            'isOwnerOrAdmin'     => $isOwnerOrAdmin,
            'invitableUsers'     => $invitableUsers,
            'myOfficialId'       => $myOfficial?->id ?? $document->official_id,
            'myDefaultLabel'     => $myCollaborator?->signer_label ?: ($user->position ?: $user->name),
        ]);
    }

    public function process(Request $request, $id, PdfSignatureService $service)
    {
        $user = $request->user();
        $document = Document::with('signatures')->findOrFail($id);
        abort_unless($document->canBeSignedBy($user), 403, 'Akses ditolak: Anda tidak memiliki izin TTD pada dokumen ini.');

        $isOwnerOrAdmin = $document->isOwnedByOrAdmin($user);
        $myOfficial = Official::where('user_id', $user->id)->first();
        $signaturesInput = null;

        if ($request->filled('signatures_json')) {
            $decoded = json_decode((string) $request->input('signatures_json'), true);
            if (!is_array($decoded) || count($decoded) === 0) {
                return back()->with('error', 'Minimal harus ada 1 segel TTD pada dokumen.');
            }

            if ($isOwnerOrAdmin) {
                $signaturesInput = [];
                foreach ($decoded as $item) {
                    $signaturesInput[] = [
                        'official_id'       => (int) ($item['official_id'] ?? $document->official_id),
                        'signed_by_user_id' => !empty($item['signed_by_user_id']) ? (int) $item['signed_by_user_id'] : $user->id,
                        'signer_label'      => isset($item['signer_label']) ? trim((string) $item['signer_label']) : null,
                        'page_number'       => max(1, (int) ($item['page_number'] ?? 1)),
                        'pos_x'             => (float) ($item['pos_x'] ?? 20),
                        'pos_y'             => (float) ($item['pos_y'] ?? 20),
                        'qr_size'           => max(12, min(100, (float) ($item['qr_size'] ?? 30))),
                    ];
                }
            } else {
                // KOLABORATOR: wajib pertahankan semua TTD milik user lain yang sudah tersimpan di DB
                $preservedOthers = $document->signatures
                    ->filter(fn ($s) => (int) $s->signed_by_user_id !== (int) $user->id)
                    ->map(fn ($s) => [
                        'official_id'       => $s->official_id,
                        'signed_by_user_id' => $s->signed_by_user_id,
                        'signer_label'      => $s->signer_label,
                        'page_number'       => $s->page_number,
                        'pos_x'             => $s->pos_x,
                        'pos_y'             => $s->pos_y,
                        'qr_size'           => $s->qr_size,
                        'signature_uuid'    => $s->signature_uuid,
                        'signed_at'         => $s->signed_at,
                    ])->values()->all();

                $ownSubmitted = [];
                foreach ($decoded as $item) {
                    if (!empty($item['locked'])) {
                        continue;
                    }
                    $ownSubmitted[] = [
                        'official_id'       => $myOfficial?->id ?? (int) ($item['official_id'] ?? $document->official_id),
                        'signed_by_user_id' => $user->id,
                        'signer_label'      => isset($item['signer_label']) ? trim((string) $item['signer_label']) : ($user->position ?: $user->name),
                        'page_number'       => max(1, (int) ($item['page_number'] ?? 1)),
                        'pos_x'             => (float) ($item['pos_x'] ?? 20),
                        'pos_y'             => (float) ($item['pos_y'] ?? 20),
                        'qr_size'           => max(12, min(100, (float) ($item['qr_size'] ?? 30))),
                    ];
                }

                if (empty($ownSubmitted)) {
                    return back()->with('error', 'Tambahkan minimal 1 segel TTD milik Anda sebelum menyimpan.');
                }

                $signaturesInput = array_merge($preservedOthers, $ownSubmitted);
            }
        } else {
            $document->update([
                'pos_x'   => $request->pos_x,
                'pos_y'   => $request->pos_y,
                'qr_size' => $request->qr_size,
            ]);
        }

        $signedDoc = $service->signDocument($document, $signaturesInput);

        // Jika user ini adalah kolaborator, tandai status undangan TTD-nya menjadi 'signed'
        DocumentCollaborator::where('document_id', $document->id)
            ->where('user_id', $user->id)
            ->update([
                'status'    => 'signed',
                'signed_at' => now(),
            ]);

        $sigCount = $signedDoc->signatures()->count();

        return redirect()->route('admin.arsip')->with(
            'success',
            "Segel Kriptografi Ed25519 berhasil diterbitkan! ({$sigCount} TTD, {$signedDoc->total_pages} halaman terkunci dengan Page-Lock Chain & QR Abadi)."
        );
    }

    /**
     * Undang user terdaftar lain untuk ikut TTD pada dokumen yang sama.
     */
    public function inviteCollaborator(Request $request, Document $document)
    {
        abort_unless($document->isOwnedByOrAdmin($request->user()), 403, 'Hanya pemilik dokumen atau Admin yang dapat mengundang penandatangan lain.');

        $request->validate([
            'user_id'      => ['required', 'exists:users,id'],
            'signer_label' => ['nullable', 'string', 'max:100'],
        ]);

        $targetUser = User::where('id', $request->user_id)->where('is_active', true)->first();
        if (!$targetUser) {
            return back()->with('error', 'User tujuan tidak ditemukan atau akunnya sedang dinonaktifkan.');
        }

        if ((int) $targetUser->id === (int) $document->user_id) {
            return back()->with('error', 'User tersebut sudah merupakan pemilik dokumen ini.');
        }

        // Pastikan user yang diundang memiliki profil Official agar langsung bisa TTD
        Official::firstOrCreate(
            ['user_id' => $targetUser->id],
            [
                'name'     => $targetUser->name,
                'position' => $targetUser->position ?? 'Pejabat Penandatangan',
            ]
        );

        $collaborator = DocumentCollaborator::updateOrCreate(
            [
                'document_id' => $document->id,
                'user_id'     => $targetUser->id,
            ],
            [
                'invited_by'   => $request->user()->id,
                'signer_label' => trim((string) $request->signer_label) ?: ($targetUser->position ?: $targetUser->name),
                'status'       => 'pending',
            ]
        );

        $collaborator->load('user');
        $editorUrl = route('pdf.editor', $document->id);

        try {
            Mail::to($targetUser->email)->send(new DocumentCoSignInviteMail(
                $document,
                $collaborator,
                $editorUrl,
                $request->user()->name
            ));
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim email notifikasi TTD bersama: ' . $e->getMessage());
        }

        return back()->with('success', "{$targetUser->name} ({$targetUser->position}) berhasil diundang untuk ikut TTD dokumen ini!");
    }

    /**
     * Hapus undangan kolaborator dari dokumen.
     */
    public function removeCollaborator(Request $request, Document $document, DocumentCollaborator $collaborator)
    {
        abort_unless($document->isOwnedByOrAdmin($request->user()), 403);
        abort_unless((int) $collaborator->document_id === (int) $document->id, 404);

        $name = $collaborator->user?->name ?? 'User';
        $collaborator->delete();

        return back()->with('success', "Akses TTD bersama untuk {$name} telah dihapus.");
    }
}
