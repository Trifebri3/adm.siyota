<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Verifikasi Keaslian Dokumen | Yota Adiwidya Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen py-10 px-4 sm:px-6">

<div class="max-w-3xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-900 text-white rounded-3xl p-7 shadow-xl">
        <div class="flex items-center gap-3.5">
            <div class="bg-white p-2 rounded-2xl shrink-0">
                <img src="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}" alt="Logo YOTA" class="h-10 w-auto">
            </div>
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-lime-400">YOTA ADIWIDYA CENTER</span>
                <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Pusat Verifikasi Keaslian Dokumen</h1>
                <p class="text-xs text-slate-400 mt-0.5">Periksa keabsahan surat resmi melalui unggah file PDF atau pindai Kode QR Abadi.</p>
            </div>
        </div>
        <a href="{{ route('verify.offline-tool') }}" class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-black transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <span>Alat Verifikasi Offline</span>
        </a>
    </div>

    {{-- METODE 1: VERIFIKASI DENGAN UPLOAD FILE PDF --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-5">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600">METODE 1 • PALING MUDAH</span>
            <h2 class="text-lg font-extrabold text-slate-900 mt-0.5">Verifikasi dengan Mengunggah File PDF</h2>
            <p class="text-xs text-slate-500 mt-1">Unggah file PDF surat resmi yang Anda terima untuk mencocokkan sidik jari digital dokumen secara instan.</p>
        </div>

        <form method="POST" action="{{ route('verify.offline') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <label for="pdf_file" class="flex flex-col items-center justify-center border-2 border-dashed border-slate-300 hover:border-emerald-500 bg-slate-50/70 hover:bg-emerald-50/40 rounded-2xl p-8 text-center cursor-pointer transition">
                <svg class="w-9 h-9 text-slate-400 mb-2.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <span class="text-sm font-bold text-slate-800" id="pdfFileLabel">Pilih atau jatuhkan file PDF di sini</span>
                <span class="text-[11px] text-slate-400 mt-1">Format PDF • Maksimal 20 MB</span>
                <input type="file" name="pdf_file" id="pdf_file" accept="application/pdf" required class="hidden"
                       onchange="document.getElementById('pdfFileLabel').textContent = this.files[0]?.name || 'Pilih file PDF';">
            </label>

            <button type="submit" class="w-full py-3.5 rounded-xl bg-slate-900 hover:bg-emerald-600 text-white font-black text-xs uppercase tracking-widest transition">
                Periksa Keaslian File PDF
            </button>
        </form>

        @if(isset($fileResult) && $fileResult !== null)
            @if($fileResult['valid'])
                @php
                    $doc = $fileResult['document'];
                    $att = $fileResult['attachment'] ?? null;
                @endphp
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-5 space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <div class="text-sm font-extrabold text-emerald-900">
                                {{ $att ? 'Lampiran PDF Asli & Terverifikasi' : 'Dokumen Asli & Terverifikasi' }}
                            </div>
                            <p class="text-xs text-emerald-700 mt-0.5">{{ $fileResult['reason'] }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-white rounded-xl p-4 border border-emerald-100 text-xs">
                        @if($att)
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Judul Lampiran</span>
                                <span class="font-bold text-slate-900">{{ $att->title }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Terhubung ke Surat</span>
                                <span class="font-bold text-slate-900">{{ $doc?->title ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Nomor Surat Induk</span>
                                <span class="font-mono font-bold text-slate-900">{{ $doc?->letter_number ?: '-' }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Halaman &amp; Ukuran</span>
                                <span class="font-semibold text-slate-700">{{ $att->total_pages }} Hal ({{ \App\Models\DocumentAttachment::formatBytes($att->compressed_size_bytes) }})</span>
                            </div>
                        @else
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Perihal / Judul</span>
                                <span class="font-bold text-slate-900">{{ $doc->title }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Nomor Surat</span>
                                <span class="font-mono font-bold text-slate-900">{{ $doc->letter_number ?: '-' }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Jenis Dokumen</span>
                                <span class="font-semibold text-slate-700">{{ $doc->doc_type }} ({{ $doc->total_pages ?? 1 }} Halaman)</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Penandatangan</span>
                                <span class="font-bold text-slate-900">
                                    @if($doc->signatures->isNotEmpty())
                                        {{ $doc->signatures->map(fn($s) => $s->official?->name)->filter()->unique()->implode(', ') }}
                                    @else
                                        {{ $doc->official?->name ?? '-' }}
                                    @endif
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end">
                        @if($att)
                            <a href="{{ route('verify.attachment', $att->verification_token) }}" class="text-xs font-extrabold text-emerald-700 hover:underline">
                                Lihat Detail Sertifikat Lampiran →
                            </a>
                        @else
                            <a href="{{ route('verify', $doc->verification_token) }}" class="text-xs font-extrabold text-emerald-700 hover:underline">
                                Lihat Detail Sertifikat Lengkap →
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-2xl bg-red-50 border border-red-200 p-5 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-red-900">Dokumen Tidak Valid / Tidak Terdaftar</div>
                        <p class="text-xs text-red-700 mt-0.5">{{ $fileResult['reason'] }}</p>
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- METODE 2: VERIFIKASI KODE QR ABADI (OFFLINE) --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-5">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">METODE 2 • VERIFIKASI MANDIRI (OFFLINE)</span>
            <h2 class="text-lg font-extrabold text-slate-900 mt-0.5">Verifikasi Tautan / Kode QR Abadi</h2>
            <p class="text-xs text-slate-500 mt-1">Tempel hasil pindai Kode QR dari dokumen untuk memeriksa keaslian tanda tangan digital secara matematis.</p>
        </div>

        <form method="POST" action="{{ route('verify.offline') }}" class="space-y-4">
            @csrf
            <textarea name="qr_token" id="qr_token" rows="3" required
                placeholder="Tempel tautan hasil pindai QR (https://adm.siyota.or.id/verify/...#Y2....)"
                class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-mono text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none">{{ $rawInput }}</textarea>

            <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs uppercase tracking-widest transition">
                Verifikasi Kode QR Abadi
            </button>
        </form>

        @if($result !== null)
            @if($result['valid'])
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 space-y-3">
                    <div class="text-emerald-800 font-extrabold text-sm">{{ $result['reason'] }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        @foreach(($result['payload'] ?? []) as $k => $v)
                            @if($k !== 'pg')
                            <div class="bg-white rounded-xl p-3 border border-emerald-100">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ $k }}</span>
                                <span class="font-bold text-slate-900 break-all">{{ is_scalar($v) ? $v : json_encode($v) }}</span>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bg-red-50 border border-red-200 rounded-2xl p-4 text-red-700 text-xs font-bold">
                    {{ $result['reason'] }}
                </div>
            @endif
        @endif

        <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-400 flex flex-wrap justify-between gap-2">
            <span>ID Kunci Publik Resmi YOTA: <strong class="font-mono text-slate-600">{{ $publicKeyFingerprint }}</strong></span>
            <a href="{{ route('login') }}" class="font-bold text-slate-600 hover:text-slate-900">Kembali ke Portal Login →</a>
        </div>
    </div>

</div>

<script>
    if (window.location.hash && window.location.hash.length > 5 && !document.getElementById('qr_token').value) {
        document.getElementById('qr_token').value = window.location.href;
    }
</script>
</body>
</html>
