<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-xl text-slate-900 leading-tight">
                    Stiker TTD QR Kriptografi (Tanpa Upload Dokumen)
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat QR TTD siap download (PNG/SVG) untuk ditempel di Word, Canva, atau Pengumuman. Terkunci tanda tangan Ed25519 (Key ID: <span class="font-mono font-bold">{{ $fingerprint }}</span>).
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{ mode: 'document', isSecret: true }">

            @if (session('success'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Pembuatan TTD QR -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Buat Stiker TTD QR Baru</h3>
                        <p class="text-xs text-slate-500">Pilih mode sesuai kebutuhan: Dokumen Sekret (ketat + PIN opsional) atau Announcement Global (lebih fleksibel).</p>
                    </div>

                    <div class="inline-flex rounded-xl bg-slate-100 p-1">
                        <button type="button" @click="mode = 'document'; isSecret = true"
                            :class="mode === 'document' ? 'bg-slate-900 text-lime-300 shadow-sm' : 'text-slate-600'"
                            class="px-4 py-2 rounded-lg text-xs font-bold transition">
                            TTD Dokumen / Surat Sekret
                        </button>
                        <button type="button" @click="mode = 'announcement'; isSecret = false"
                            :class="mode === 'announcement' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600'"
                            class="px-4 py-2 rounded-lg text-xs font-bold transition">
                            TTD Global Announcement
                        </button>
                    </div>
                </div>

                <form method="POST" action="{{ route('qr-signatures.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <div class="grid md:grid-cols-2 gap-4">
                        <div x-show="mode === 'document'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Surat / Dokumen <span class="text-rose-500">*</span></label>
                            <input type="text" name="document_number" :required="mode === 'document'"
                                placeholder="Contoh: 014/ADM-YOTA/I/2027"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="text-[11px] text-slate-400 mt-1">Dicetak di stiker &amp; dikunci Ed25519 agar QR tidak bisa ditempel ke surat lain.</p>
                        </div>

                        <div x-show="mode === 'announcement'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Unit / Divisi Penerbit</label>
                            <input type="text" name="unit_name" value="YOTA Adiwidya Center"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1" x-text="mode === 'announcement' ? 'Judul / Lingkup Pengumuman *' : 'Perihal / Judul Dokumen *'"></label>
                            <input type="text" name="title" required
                                :placeholder="mode === 'announcement' ? 'Contoh: Pengesahan Pengumuman Resmi Beasiswa YOTA 2027' : 'Contoh: Surat Tugas Tim Lapangan BioTag'"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tujuan / Penerima (Opsional)</label>
                            <input type="text" name="recipient" placeholder="Contoh: Kepala Dinas / Publik"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Terbit <span class="text-rose-500">*</span></label>
                            <input type="date" name="issued_date" value="{{ now()->format('Y-m-d') }}" required
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Berlaku Sampai (Opsional)</label>
                            <input type="date" name="expires_at"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan / Catatan Verifikasi (Opsional)</label>
                        <textarea name="summary" rows="2"
                            placeholder="Ringkasan singkat isi dokumen/pengumuman yang akan tampil saat QR diverifikasi..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    </div>

                    <!-- Proteksi PIN untuk Dokumen Sekret -->
                    <div x-show="mode === 'document'" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-4">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="is_secret" value="1" x-model="isSecret" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                            <div>
                                <span class="block text-xs font-bold text-slate-900">Mode Sekret (Wajib PIN saat di-scan)</span>
                                <span class="block text-[11px] text-slate-500">Pembaca harus memasukkan PIN rahasia sebelum melihat detail perihal, penerima, dan ringkasan dokumen.</span>
                            </div>
                        </label>
                        <div x-show="isSecret" class="w-full sm:w-56">
                            <input type="text" name="pin" :required="mode === 'document' && isSecret" minlength="4" maxlength="12"
                                placeholder="Masukkan PIN (4-12 karakter)"
                                class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-slate-900 focus:ring-slate-900">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 text-lime-300 text-xs font-extrabold hover:bg-slate-800 transition shadow-sm">
                            Generate &amp; Tanda Tangani Stiker QR (Ed25519)
                        </button>
                    </div>
                </form>
            </div>

            <!-- Daftar Stiker TTD QR -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse ($signatures as $sig)
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $sig->mode === 'announcement' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-900 text-lime-300' }}">
                                    {{ $sig->mode === 'announcement' ? 'Global Announcement' : 'Dokumen Resmi' }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $sig->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $sig->status === 'active' ? 'Aktif' : 'Dicabut' }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-center gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200">
                                <div class="w-24 h-24 shrink-0 bg-white rounded-xl p-1.5 border border-slate-200 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                                    {!! $qrSvgs[$sig->id] ?? '' !!}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-mono text-[11px] font-bold text-emerald-700">{{ $sig->sticker_code }}</div>
                                    <div class="font-bold text-sm text-slate-900 truncate">{{ $sig->title }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $sig->document_number ?: $sig->unit_name }}</div>
                                    <div class="text-[11px] text-slate-500 mt-1">{{ $sig->signer_name }} • {{ $sig->issued_date?->format('d M Y') }}</div>
                                    @if ($sig->is_secret)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Sekret (PIN)</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                    onclick="downloadStickerPng('{{ route('qr-signatures.download-svg', $sig) }}', '{{ \Illuminate\Support\Str::slug($sig->sticker_code.'-'.$sig->title) }}.png')"
                                    class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 text-center">
                                    Download PNG
                                </button>
                                <a href="{{ route('qr-signatures.download-svg', $sig) }}"
                                    class="px-3 py-2 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 text-center">
                                    Download SVG
                                </a>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <a href="{{ route('verify.sticker', $sig->token) }}" target="_blank" class="font-bold text-emerald-700 hover:underline">
                                    Cek Verifikasi ({{ $sig->scan_count }} scan)
                                </a>

                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('qr-signatures.toggle', $sig) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="font-bold {{ $sig->status === 'active' ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                            {{ $sig->status === 'active' ? 'Cabut' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('qr-signatures.destroy', $sig) }}" onsubmit="return confirm('Hapus stiker TTD QR ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-bold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 bg-white rounded-3xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                        Belum ada stiker TTD QR. Buat yang pertama menggunakan form di atas.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $signatures->links() }}
            </div>
        </div>
    </div>

    <script>
        async function downloadStickerPng(svgUrl, filename) {
            try {
                const res = await fetch(svgUrl, { credentials: 'same-origin' });
                const svgText = await res.text();
                const blob = new Blob([svgText], { type: 'image/svg+xml;charset=utf-8' });
                const url = URL.createObjectURL(blob);
                const img = new Image();
                img.onload = function () {
                    const scale = 2;
                    const canvas = document.createElement('canvas');
                    canvas.width = 520 * scale;
                    canvas.height = 240 * scale;
                    const ctx = canvas.getContext('2d');
                    ctx.scale(scale, scale);
                    ctx.drawImage(img, 0, 0, 520, 240);
                    URL.revokeObjectURL(url);
                    const pngUrl = canvas.toDataURL('image/png');
                    const a = document.createElement('a');
                    a.href = pngUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                };
                img.src = url;
            } catch (e) {
                alert('Gagal membuat PNG, silakan gunakan Download SVG.');
            }
        }
    </script>
</x-app-layout>
