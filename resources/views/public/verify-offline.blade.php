<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi QR Abadi (Offline Cryptographic Verifier) | YOTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-6">

<div class="max-w-2xl w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
    <div class="flex items-center justify-between gap-4 border-b border-slate-800 pb-5">
        <div>
            <span class="text-[10px] font-black uppercase tracking-[0.2em] text-lime-400">QR ABADI • ED25519 CRYPTOGRAPHY</span>
            <h1 class="text-2xl font-black mt-1">Verifikasi Sertifikat Offline</h1>
            <p class="text-xs text-slate-400 mt-1">Validasi tanda tangan digital secara matematis tanpa memerlukan database.</p>
        </div>
        <a href="{{ route('verify.offline-tool') }}" class="shrink-0 px-4 py-2.5 rounded-xl bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-black">
            Unduh HTML Offline
        </a>
    </div>

    <div class="bg-slate-950 rounded-2xl p-4 border border-slate-800 text-xs font-mono space-y-1">
        <div class="text-slate-400">YOTA Official Ed25519 Public Key Fingerprint: <span class="text-emerald-400 font-bold">{{ $publicKeyFingerprint }}</span></div>
        <div class="text-slate-500 break-all">Public Key (Base64URL): <span class="text-slate-300">{{ $publicKeyBase64Url }}</span></div>
    </div>

    <form method="POST" action="{{ route('verify.offline') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">
                Tempel Hasil Scan QR Abadi (URL Lengkap atau Token YOTA1....)
            </label>
            <textarea name="qr_token" id="qr_token" rows="4" required
                placeholder="https://adm.siyota.org/verify/...#YOTA1.eyJ2IjoiWU9U... atau YOTA1-PL...."
                class="w-full bg-slate-950 border border-slate-700 rounded-2xl p-4 text-xs font-mono text-lime-200 focus:border-lime-400 focus:outline-none">{{ $rawInput }}</textarea>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs uppercase tracking-widest transition">
            Verifikasi Tanda Tangan Ed25519
        </button>
    </form>

    @if($result !== null)
        @if($result['valid'])
            <div class="bg-emerald-950/60 border border-emerald-500/40 rounded-2xl p-5 space-y-3">
                <div class="flex items-center gap-2 text-emerald-400 font-black text-sm">
                    <span>✓</span> {{ $result['reason'] }}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    @foreach(($result['payload'] ?? []) as $k => $v)
                        <div class="bg-slate-950/70 rounded-xl p-2.5 border border-emerald-900/50">
                            <span class="text-[9px] uppercase tracking-widest text-slate-400 block">{{ strtoupper($k) }}</span>
                            <span class="font-mono text-emerald-200 break-all">{{ is_scalar($v) ? $v : json_encode($v) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="bg-red-950/60 border border-red-500/40 rounded-2xl p-5 text-red-300 text-xs font-bold">
                ✕ {{ $result['reason'] }}
            </div>
        @endif
    @endif
</div>

<script>
    // Jika dibuka dengan #YOTA1... di URL, otomatis isi ke textarea
    if (window.location.hash && window.location.hash.length > 5 && !document.getElementById('qr_token').value) {
        document.getElementById('qr_token').value = window.location.href;
    }
</script>
</body>
</html>
