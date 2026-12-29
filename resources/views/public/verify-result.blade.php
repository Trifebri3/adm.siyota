<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Verifikasi Kriptografi Dokumen | YOTA Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .premium-card { background: #ffffff; border: 1px solid #f1f5f9; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.04); border-radius: 2.5rem; }
        .gradient-success { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
    </style>
</head>
<body class="antialiased">

    <div class="min-h-screen flex flex-col items-center justify-center p-4 sm:p-8">

        <div class="mb-8 transform transition hover:scale-105 duration-300">
            <img src="https://siyota.or.id/image/logo.png" alt="YOTA Logo" class="h-16 w-auto">
        </div>

        <div class="max-w-lg w-full premium-card overflow-hidden">

            <div class="p-8 sm:p-10 text-center border-b border-slate-100">
                <div class="w-20 h-20 gradient-success rounded-3xl flex items-center justify-center mx-auto mb-5 shadow-xl shadow-emerald-100">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04a11.357 11.357 0 00-1.173 4.593a11.703 11.703 0 005.615 10.158L12 22l3.176-1.248a11.703 11.703 0 005.615-10.158a11.357 11.357 0 00-1.173-4.593z"></path>
                    </svg>
                </div>

                @if($document->status === 'ultra_secret')
                    <span class="inline-block px-4 py-1 bg-slate-900 text-lime-400 text-[10px] font-black uppercase tracking-[0.2em] rounded-full mb-3">Ultra-Secret Ed25519 Seal</span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dokumen Tersegel Permanen</h1>
                @else
                    <span class="inline-block px-4 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-[0.2em] rounded-full mb-3">Ed25519 + Eternal QR Verified</span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dokumen Terverifikasi</h1>
                @endif
                <p class="text-slate-500 mt-1 text-xs">Dilindungi Kriptografi Asimetris Ed25519 &amp; Page-Lock Chain.</p>
            </div>

            <div class="p-8 sm:p-10 space-y-6">

                {{-- Info Dokumen --}}
                <div class="bg-slate-50 rounded-[1.8rem] p-6 border border-slate-100 space-y-4">
                    <div>
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Judul Dokumen</span>
                        <p class="text-sm font-bold text-slate-800 leading-snug">{{ $document->title }}</p>
                    </div>

                    <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-200/60">
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Jenis</span>
                            <p class="text-[11px] font-semibold text-slate-700">{{ $document->doc_type }}</p>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Halaman</span>
                            <p class="text-[11px] font-semibold text-slate-700">{{ $document->total_pages ?? 1 }} Hal</p>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Waktu Sah</span>
                            <p class="text-[11px] font-semibold text-slate-700">{{ $document->updated_at->translatedFormat('d/m/Y H:i') }}</p>
                        </div>
                    </div>

                    {{-- Daftar Semua Penandatangan (Multi-TTD) --}}
                    <div class="pt-4 border-t border-slate-200/60 space-y-2.5">
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">
                            Penandatangan Sah ({{ max(1, $document->signatures->count()) }} TTD)
                        </span>

                        @if($document->signatures->isNotEmpty())
                            @foreach($document->signatures as $idx => $sig)
                                <div class="bg-white rounded-xl p-3 border border-slate-200/70 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-slate-800">
                                            {{ $sig->official->name ?? $document->official->name }}
                                            @if($sig->signer_label)
                                                <span class="text-[10px] font-semibold text-emerald-700">({{ $sig->signer_label }})</span>
                                            @endif
                                        </p>
                                        <p class="text-[10px] text-slate-500">{{ $sig->official->position ?? 'Pejabat Berwenang' }} • Hal {{ $sig->page_number }}/{{ $document->total_pages ?? 1 }}</p>
                                    </div>
                                    <span class="text-[9px] font-mono font-bold px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        #{{ strtoupper(substr(str_replace('-', '', $sig->signature_uuid), 0, 8)) }}
                                    </span>
                                </div>
                            @endforeach
                        @else
                            <p class="text-sm font-bold text-slate-800">{{ $document->official->name }}</p>
                            <p class="text-[10px] text-slate-500 font-medium">{{ $document->official->position ?? 'Pejabat Berwenang' }}</p>
                        @endif
                    </div>
                </div>

                {{-- Cryptographic Page-Lock Keys (Multi-Page) --}}
                @if($document->encryption && !empty($document->encryption->page_lock_keys))
                <div class="bg-slate-900 text-slate-100 rounded-[1.8rem] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-lime-400 uppercase tracking-widest">Cryptographic Page-Lock Chain</span>
                        <span class="text-[9px] font-mono text-slate-400">PK: {{ $document->encryption->public_key_fingerprint ?? $publicKeyFingerprint }}</span>
                    </div>

                    @if($document->chain_root_hash)
                        <div class="bg-slate-950/70 rounded-xl p-2.5 border border-slate-800">
                            <span class="text-[8.5px] text-slate-400 uppercase tracking-widest block">Master Chain Root Hash (SHA-256)</span>
                            <code class="text-[10px] text-emerald-400 break-all font-mono">{{ strtoupper($document->chain_root_hash) }}</code>
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        @foreach($document->encryption->page_lock_keys as $pg => $lock)
                            <div class="flex items-center justify-between bg-slate-800/70 px-3 py-2 rounded-lg text-[10px] font-mono">
                                <span class="text-slate-300 font-bold">Hal {{ $lock['page'] ?? $pg }}</span>
                                <span class="text-lime-300">{{ $lock['lock_key'] ?? '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Daftar Lampiran Resmi Terverifikasi Kriptografi --}}
                @if($document->attachments && $document->attachments->isNotEmpty())
                <div class="bg-emerald-50/70 rounded-[1.8rem] p-5 border border-emerald-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-emerald-700 uppercase tracking-widest">
                            Lampiran Resmi Terverifikasi ({{ $document->attachments->count() }})
                        </span>
                        <span class="text-[9px] font-bold text-emerald-600 uppercase">PDF • Ed25519</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($document->attachments as $att)
                            <a href="{{ route('verify.attachment', $att->verification_token) }}"
                               class="block bg-white hover:bg-emerald-50 rounded-xl p-3 border border-emerald-100 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $att->title }}</p>
                                        <p class="text-[10px] text-slate-500">
                                            {{ $att->total_pages }} Hal • {{ \App\Models\DocumentAttachment::formatBytes($att->compressed_size_bytes) }} • Kunci: <span class="font-mono">{{ strtoupper(substr($att->chain_root_hash, 0, 10)) }}…</span>
                                        </p>
                                    </div>
                                    <span class="shrink-0 text-[10px] font-extrabold text-emerald-700">Verifikasi →</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Cek Integritas File PDF --}}
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 text-center">Verifikasi Integritas File PDF</h3>

                    @if(session('integrity_status') === 'match')
                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 mb-4 flex items-center gap-3">
                            <div class="text-emerald-600 font-bold text-lg">✓</div>
                            <p class="text-[11px] font-bold text-emerald-800 uppercase tracking-tight">File 100% Identik, Asli &amp; Tidak Pernah Dimodifikasi</p>
                        </div>
                    @elseif(session('integrity_status') === 'mismatch')
                        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-4 flex items-center gap-3">
                            <div class="text-red-600 font-bold text-lg">✕</div>
                            <p class="text-[11px] font-bold text-red-800 uppercase tracking-tight">Peringatan: File Tidak Cocok / Telah Dimodifikasi!</p>
                        </div>
                    @endif

                    <form action="{{ route('verify.file-check', $document->verification_token) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="document_file" id="file_input" class="hidden" onchange="this.form.submit()" accept="application/pdf">
                        <label for="file_input" class="w-full flex items-center justify-center gap-3 py-4 rounded-2xl border-2 border-dashed border-slate-200 text-slate-500 font-bold text-[10px] uppercase tracking-[0.18em] cursor-pointer hover:border-emerald-400 hover:text-emerald-600 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                            Unggah PDF untuk Cek Keaslian Hash
                        </label>
                    </form>
                </div>

                {{-- Eternal QR Offline Verification Links --}}
                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5 justify-center">
                    <a href="{{ route('verify.offline') }}" class="text-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-extrabold uppercase tracking-wider transition">
                        Verifikasi QR Abadi
                    </a>
                    <a href="{{ route('verify.offline-tool') }}" class="text-center px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-extrabold uppercase tracking-wider transition">
                        Unduh Verifier Offline
                    </a>
                </div>

                <div class="text-center pt-2">
                    <p class="text-[9px] font-black text-slate-700 uppercase tracking-[0.3em]">&copy; 2026 YOTA ADIWIDYA CENTER</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
