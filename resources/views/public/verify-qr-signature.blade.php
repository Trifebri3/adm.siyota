<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi TTD QR Resmi · ADM SIYOTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 py-10 px-4">
    <div class="max-w-xl mx-auto">
        @if (! $found)
            <div class="bg-white rounded-3xl border border-rose-200 shadow-sm p-8 text-center">
                <div class="inline-flex px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-extrabold uppercase">Tidak Ditemukan</div>
                <h1 class="text-xl font-extrabold text-slate-900 mt-3">QR Tanda Tangan Tidak Valid</h1>
                <p class="text-sm text-slate-600 mt-2">Token stiker TTD QR tidak terdaftar di sistem ADM SIYOTA.</p>
            </div>
        @else
            @php
                $isActive = $sig->status === 'active' && ! $isExpired && $cryptoValid;
            @endphp
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-6 {{ $isActive ? 'bg-slate-900 text-white' : 'bg-rose-900 text-white' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider {{ $isActive ? 'bg-lime-300 text-slate-900' : 'bg-rose-200 text-rose-900' }}">
                            @if (! $cryptoValid)
                                Signature Kriptografi Tidak Valid
                            @elseif ($sig->status !== 'active')
                                TTD QR Dicabut (Revoked)
                            @elseif ($isExpired)
                                Masa Berlaku Habis
                            @elseif ($sig->mode === 'announcement')
                                TTD Global Announcement Resmi
                            @else
                                E-TTD Dokumen Terverifikasi
                            @endif
                        </span>
                        <span class="font-mono text-xs opacity-80">{{ $sig->sticker_code }}</span>
                    </div>
                    <h1 class="text-lg font-extrabold mt-3">Verifikasi Keaslian Tanda Tangan Digital</h1>
                    <p class="text-xs text-slate-300 mt-1">Ed25519 Key ID: <span class="font-mono">{{ $sig->public_key_fingerprint }}</span></p>
                </div>

                <div class="p-6 space-y-4">
                    @if (! $unlocked)
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200">
                            <h2 class="text-sm font-extrabold text-amber-900">Dokumen Terproteksi PIN Rahasia</h2>
                            <p class="text-xs text-amber-800 mt-1">
                                Stiker TTD QR ini bersifat sekret. Masukkan PIN dari penerbit dokumen untuk membuka detail metadata dokumen resmi.
                            </p>

                            @if ($errors->any())
                                <p class="text-xs font-bold text-rose-600 mt-2">{{ $errors->first('pin') }}</p>
                            @endif

                            <form method="POST" action="{{ route('verify.sticker.unlock', $sig->token) }}" class="mt-3 flex gap-2">
                                @csrf
                                <input type="password" name="pin" required placeholder="Masukkan PIN..."
                                    class="flex-1 rounded-xl border border-amber-300 px-3 py-2 text-sm font-mono">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                                    Buka Detail
                                </button>
                            </form>
                        </div>
                    @else
                        @if ($sig->mode === 'document')
                            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                                <strong>Anti-Pemalsuan:</strong> Pastikan <strong>Nomor Surat</strong> dan <strong>Perihal</strong> pada dokumen fisik sama persis dengan data resmi di bawah ini.
                            </div>
                        @endif

                        <dl class="divide-y divide-slate-100 text-sm">
                            @if ($sig->document_number)
                                <div class="py-2.5 flex justify-between gap-4">
                                    <dt class="text-slate-500 text-xs">Nomor Dokumen</dt>
                                    <dd class="font-mono font-bold text-slate-900 text-right">{{ $sig->document_number }}</dd>
                                </div>
                            @endif
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-slate-500 text-xs">{{ $sig->mode === 'announcement' ? 'Pengumuman' : 'Perihal / Judul' }}</dt>
                                <dd class="font-bold text-slate-900 text-right">{{ $sig->title }}</dd>
                            </div>
                            @if ($sig->unit_name)
                                <div class="py-2.5 flex justify-between gap-4">
                                    <dt class="text-slate-500 text-xs">Unit / Lembaga</dt>
                                    <dd class="font-semibold text-slate-800 text-right">{{ $sig->unit_name }}</dd>
                                </div>
                            @endif
                            @if ($sig->recipient)
                                <div class="py-2.5 flex justify-between gap-4">
                                    <dt class="text-slate-500 text-xs">Tujuan / Penerima</dt>
                                    <dd class="font-semibold text-slate-800 text-right">{{ $sig->recipient }}</dd>
                                </div>
                            @endif
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-slate-500 text-xs">Penandatangan</dt>
                                <dd class="text-right">
                                    <div class="font-bold text-slate-900">{{ $sig->signer_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $sig->signer_position }}</div>
                                </dd>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-slate-500 text-xs">Tanggal Terbit</dt>
                                <dd class="font-semibold text-slate-800">{{ $sig->issued_date?->format('d M Y') }}</dd>
                            </div>
                            @if ($sig->summary)
                                <div class="py-2.5">
                                    <dt class="text-slate-500 text-xs mb-1">Ringkasan / Catatan</dt>
                                    <dd class="text-xs text-slate-700 leading-relaxed bg-slate-50 p-3 rounded-xl">{{ $sig->summary }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                </div>
            </div>
        @endif
    </div>
</body>
</html>
