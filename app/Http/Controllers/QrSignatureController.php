<?php

namespace App\Http\Controllers;

use App\Models\QrSignature;
use App\Services\CryptoKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrSignatureController extends Controller
{
    public function __construct(
        private readonly CryptoKeyService $crypto,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = QrSignature::query()->latest();

        if (! $user->can('manage-users')) {
            $query->where('user_id', $user->id);
        }

        $signatures = $query->paginate(12);

        $qrSvgs = [];
        foreach ($signatures as $sig) {
            $verifyUrl = route('verify.sticker', $sig->token);
            $qrSvgs[$sig->id] = (string) QrCode::format('svg')->size(180)->margin(1)->errorCorrection('M')->generate($verifyUrl);
        }

        return view('admin.qr-signatures.index', [
            'signatures' => $signatures,
            'qrSvgs' => $qrSvgs,
            'fingerprint' => $this->crypto->getPublicKeyFingerprint(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'mode' => ['required', 'in:document,announcement'],
            'document_number' => ['nullable', 'required_if:mode,document', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:200'],
            'recipient' => ['nullable', 'string', 'max:160'],
            'unit_name' => ['nullable', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'issued_date' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_date'],
            'is_secret' => ['nullable', 'boolean'],
            'pin' => ['nullable', 'required_if:is_secret,1', 'string', 'min:4', 'max:12'],
        ]);

        $isSecret = $validated['mode'] === 'document' && (bool) ($validated['is_secret'] ?? false);
        $prefix = $validated['mode'] === 'announcement' ? 'ANN-' : 'DOC-';

        $sig = new QrSignature([
            'user_id' => $user->id,
            'token' => Str::random(40),
            'sticker_code' => $prefix.strtoupper(Str::random(8)),
            'mode' => $validated['mode'],
            'document_number' => $validated['document_number'] ?? null,
            'title' => $validated['title'],
            'recipient' => $validated['recipient'] ?? null,
            'unit_name' => $validated['unit_name'] ?? 'YOTA Adiwidya Center',
            'summary' => $validated['summary'] ?? null,
            'signer_name' => $user->name,
            'signer_position' => $user->position ?: 'Pejabat / Penandatangan Resmi',
            'issued_date' => $validated['issued_date'],
            'expires_at' => $validated['expires_at'] ?? null,
            'is_secret' => $isSecret,
            'pin_hash' => $isSecret && ! empty($validated['pin']) ? Hash::make($validated['pin']) : null,
            'public_key_fingerprint' => $this->crypto->getPublicKeyFingerprint(),
            'status' => 'active',
        ]);

        $sig->ed25519_signature = $this->crypto->sign($sig->canonicalPayload());
        $sig->save();

        return redirect()
            ->route('qr-signatures.index')
            ->with('success', "Stiker TTD QR {$sig->sticker_code} berhasil dibuat & ditandatangani dengan Ed25519.");
    }

    public function downloadSvg(Request $request, QrSignature $qrSignature): Response
    {
        $this->authorizeOwnerOrAdmin($request, $qrSignature);

        $svg = $this->buildStickerSvg($qrSignature);
        $filename = Str::slug($qrSignature->sticker_code.'-'.$qrSignature->title).'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function toggleStatus(Request $request, QrSignature $qrSignature): RedirectResponse
    {
        $this->authorizeOwnerOrAdmin($request, $qrSignature);

        $next = $qrSignature->status === 'active' ? 'revoked' : 'active';
        $qrSignature->update(['status' => $next]);

        return back()->with('success', "Status TTD QR {$qrSignature->sticker_code} diubah menjadi {$next}.");
    }

    public function destroy(Request $request, QrSignature $qrSignature): RedirectResponse
    {
        $this->authorizeOwnerOrAdmin($request, $qrSignature);
        $code = $qrSignature->sticker_code;
        $qrSignature->delete();

        return back()->with('success', "Stiker TTD QR {$code} telah dihapus.");
    }

    public function verify(Request $request, string $token): View
    {
        $sig = QrSignature::where('token', $token)->first();

        if (! $sig) {
            return view('public.verify-qr-signature', [
                'found' => false,
                'cryptoValid' => false,
                'sig' => null,
                'unlocked' => false,
            ]);
        }

        $sig->increment('scan_count');
        $sig->update(['last_scanned_at' => now()]);

        $cryptoValid = $this->crypto->verify($sig->canonicalPayload(), $sig->ed25519_signature);
        $isExpired = $sig->expires_at !== null && $sig->expires_at->isPast();
        $unlocked = ! $sig->is_secret || (bool) $request->session()->get("qr_unlocked_{$sig->token}", false);

        return view('public.verify-qr-signature', [
            'found' => true,
            'cryptoValid' => $cryptoValid,
            'isExpired' => $isExpired,
            'sig' => $sig,
            'unlocked' => $unlocked,
        ]);
    }

    public function unlock(Request $request, string $token): RedirectResponse
    {
        $sig = QrSignature::where('token', $token)->firstOrFail();

        $request->validate([
            'pin' => ['required', 'string', 'max:20'],
        ]);

        if (! $sig->pin_hash || ! Hash::check($request->input('pin'), $sig->pin_hash)) {
            return back()->withErrors(['pin' => 'PIN rahasia tidak sesuai.']);
        }

        $request->session()->put("qr_unlocked_{$sig->token}", true);

        return redirect()->route('verify.sticker', $sig->token);
    }

    private function authorizeOwnerOrAdmin(Request $request, QrSignature $sig): void
    {
        $user = $request->user();
        abort_unless($user && ($sig->user_id === $user->id || $user->can('manage-users')), 403);
    }

    private function buildStickerSvg(QrSignature $sig): string
    {
        $verifyUrl = route('verify.sticker', $sig->token);
        $rawQr = (string) QrCode::format('svg')->size(200)->margin(1)->errorCorrection('M')->generate($verifyUrl);
        $qrInner = preg_replace('/<\?xml.*?\?>\s*/s', '', $rawQr);

        $badge = $sig->mode === 'announcement' ? 'TTD GLOBAL ANNOUNCEMENT' : 'E-TTD DOKUMEN RESMI';
        $badgeBg = $sig->mode === 'announcement' ? '#047857' : '#0F172A';
        $docLine = $sig->document_number ? e(Str::limit($sig->document_number, 34)) : e(Str::limit($sig->unit_name ?: 'YOTA Adiwidya Center', 34));
        $titleLine = e(Str::limit($sig->title, 38));
        $signer = e(Str::limit($sig->signer_name, 30));
        $position = e(Str::limit($sig->signer_position ?: 'Penandatangan Resmi', 34));
        $dateStr = e($sig->issued_date?->format('d M Y') ?? '');
        $codeStr = e($sig->sticker_code);
        $fpStr = e(substr($sig->public_key_fingerprint, 0, 12));

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="520" height="240" viewBox="0 0 520 240">
  <rect x="2" y="2" width="516" height="236" rx="18" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
  <rect x="2" y="2" width="516" height="36" rx="18" fill="{$badgeBg}"/>
  <rect x="2" y="22" width="516" height="16" fill="{$badgeBg}"/>
  <text x="20" y="25" font-family="Arial, Helvetica, sans-serif" font-size="11" font-weight="bold" fill="#D9F99D" letter-spacing="1.2">{$badge}</text>
  <text x="500" y="25" text-anchor="end" font-family="monospace" font-size="11" font-weight="bold" fill="#FFFFFF">{$codeStr}</text>

  <g transform="translate(18, 50)">
    <rect x="0" y="0" width="164" height="164" rx="10" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
    <svg x="7" y="7" width="150" height="150" viewBox="0 0 200 200">
      {$qrInner}
    </svg>
  </g>

  <text x="198" y="72" font-family="Arial, Helvetica, sans-serif" font-size="10" font-weight="bold" fill="#059669" letter-spacing="0.8">TERVERIFIKASI KRIPTOGRAFI ED25519</text>
  <text x="198" y="94" font-family="Arial, Helvetica, sans-serif" font-size="14" font-weight="bold" fill="#0F172A">{$titleLine}</text>
  <text x="198" y="114" font-family="monospace" font-size="11" fill="#475569">{$docLine}</text>

  <line x1="198" y1="130" x2="498" y2="130" stroke="#E2E8F0" stroke-width="1"/>

  <text x="198" y="152" font-family="Arial, Helvetica, sans-serif" font-size="13" font-weight="bold" fill="#0F172A">{$signer}</text>
  <text x="198" y="170" font-family="Arial, Helvetica, sans-serif" font-size="11" fill="#475569">{$position}</text>
  <text x="198" y="192" font-family="Arial, Helvetica, sans-serif" font-size="10" fill="#64748B">Terbit: {$dateStr}  •  Key ID: {$fpStr}</text>
  <text x="198" y="209" font-family="Arial, Helvetica, sans-serif" font-size="9.5" fill="#94A3B8">Scan QR untuk cek keaslian di adm.siyota.or.id</text>
</svg>
SVG;
    }
}
