<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Kriptografi Lampiran | YOTA Center</title>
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
            <img src="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}" alt="YOTA Logo" class="h-16 w-auto">
        </div>

        <div class="max-w-lg w-full premium-card overflow-hidden">

            <div class="p-8 sm:p-10 text-center border-b border-slate-100">
                <div class="w-20 h-20 gradient-success rounded-3xl flex items-center justify-center mx-auto mb-5 shadow-xl shadow-emerald-100">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04a11.357 11.357 0 00-1.173 4.593a11.703 11.703 0 005.615 10.158L12 22l3.176-1.248a11.703 11.703 0 005.615-10.158a11.357 11.357 0 00-1.173-4.593z"></path>
                    </svg>
                </div>

                <span class="inline-block px-4 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-[0.2em] rounded-full mb-3">
                    Lampiran Resmi • Ed25519 Verified
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Lampiran Terverifikasi</h1>
                <p class="text-slate-500 mt-1 text-xs">Dilindungi Kriptografi Asimetris Ed25519 &amp; Page-Lock Chain.</p>
            </div>

            <div class="p-8 sm:p-10 space-y-6">

                {{-- Info Lampiran --}}
                <div class="bg-slate-50 rounded-[1.8rem] p-6 border border-slate-100 space-y-4">
                    <div>
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Judul Lampiran</span>
                        <p class="text-sm font-bold text-slate-800 leading-snug">{{ $attachment->title }}</p>
                        @if($attachment->description)
                            <p class="text-xs text-slate-500 mt-1">{{ $attachment->description }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-200/60">
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Format</span>
                            <p class="text-[11px] font-bold text-red-600">PDF Only</p>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Halaman</span>
                            <p class="text-[11px] font-semibold text-slate-700">{{ $attachment->total_pages }} Hal</p>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Waktu Segel</span>
                            <p class="text-[11px] font-semibold text-slate-700">{{ ($attachment->sealed_at ?? $attachment->created_at)->translatedFormat('d/m/Y H:i') }}</p>
                        </div>
                    </div>

                    {{-- Koneksi ke Surat Induk --}}
                    @if($attachment->document)
                        <div class="pt-4 border-t border-slate-200/60 space-y-2">
                            <span class="text-[9px] font-bold text-emerald-600 uppercase tracking-widest block">
                                Terhubung Resmi ke Surat Induk
                            </span>
                            <div class="bg-white rounded-xl p-3.5 border border-emerald-100 space-y-1">
                                <p class="text-xs font-extrabold text-slate-900">{{ $attachment->document->title }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $attachment->document->doc_type }}
                                    @if($attachment->document->letter_number)
                                        • <span class="font-mono font-bold text-slate-700">{{ $attachment->document->letter_number }}</span>
                                    @endif
                                </p>
                                <div class="pt-1.5">
                                    <a href="{{ route('verify', $attachment->document->verification_token) }}"
                                       class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:underline">
                                        <span>Lihat Verifikasi Surat Induk →</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Cryptographic Page-Lock Chain --}}
                <div class="bg-slate-900 text-slate-100 rounded-[1.8rem] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-lime-400 uppercase tracking-widest">Cryptographic Page-Lock Chain</span>
                        <span class="text-[9px] font-mono text-slate-400">PK: {{ $attachment->public_key_fingerprint ?? $publicKeyFingerprint }}</span>
                    </div>

                    <div class="bg-slate-950/70 rounded-xl p-2.5 border border-slate-800">
                        <span class="text-[8.5px] text-slate-400 uppercase tracking-widest block">Master Chain Root Hash (SHA-256)</span>
                        <code class="text-[10px] text-emerald-400 break-all font-mono">{{ strtoupper($attachment->chain_root_hash) }}</code>
                    </div>

                    <div class="bg-slate-950/70 rounded-xl p-2.5 border border-slate-800">
                        <span class="text-[8.5px] text-slate-400 uppercase tracking-widest block">Status Tanda Tangan Ed25519</span>
                        <span class="text-[10px] font-bold {{ $signatureValid ? 'text-lime-400' : 'text-red-400' }}">
                            {{ $signatureValid ? '✓ VALID — Tanda Tangan Digital Ed25519 Sah' : '✕ TIDAK VALID' }}
                        </span>
                    </div>

                    @if(!empty($attachment->page_lock_keys))
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            @foreach($attachment->page_lock_keys as $pg => $lock)
                                <div class="flex items-center justify-between bg-slate-800/70 px-3 py-2 rounded-lg text-[10px] font-mono">
                                    <span class="text-slate-300 font-bold">Hal {{ $lock['page'] ?? $pg }}</span>
                                    <span class="text-lime-300">{{ $lock['lock_key'] ?? '-' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Cek Integritas File PDF Lampiran --}}
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 text-center">Verifikasi Integritas File PDF Lampiran</h3>

                    @if(session('integrity_status') === 'match')
                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 mb-4 flex items-center gap-3">
                            <div class="text-emerald-600 font-bold text-lg">✓</div>
                            <p class="text-[11px] font-bold text-emerald-800 uppercase tracking-tight">File Lampiran 100% Identik, Asli &amp; Tidak Pernah Dimodifikasi</p>
                        </div>
                    @elseif(session('integrity_status') === 'mismatch')
                        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-4 flex items-center gap-3">
                            <div class="text-red-600 font-bold text-lg">✕</div>
                            <p class="text-[11px] font-bold text-red-800 uppercase tracking-tight">Peringatan: File Lampiran Tidak Cocok / Telah Dimodifikasi!</p>
                        </div>
                    @endif

                    <form action="{{ route('verify.attachment.file-check', $attachment->verification_token) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="document_file" id="attachment_check_input" class="hidden" onchange="this.form.submit()" accept=".pdf,application/pdf">
                        <label for="attachment_check_input" class="w-full flex items-center justify-center gap-3 py-4 rounded-2xl border-2 border-dashed border-slate-200 text-slate-500 font-bold text-[10px] uppercase tracking-[0.18em] cursor-pointer hover:border-emerald-400 hover:text-emerald-600 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                            Unggah PDF Lampiran untuk Cek Keaslian Hash
                        </label>
                    </form>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5 justify-center">
                    <a href="{{ route('verify.offline') }}" class="text-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-extrabold uppercase tracking-wider transition">
                        Pusat Verifikasi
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
