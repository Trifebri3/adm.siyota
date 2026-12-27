<x-app-layout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2.5 shadow-sm">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold flex items-center gap-2.5 shadow-sm">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1 shadow-sm">
                <p class="font-black uppercase tracking-wider">Periksa kembali data lampiran:</p>
                <ul class="list-disc list-inside font-semibold">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div>
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">LAMPIRAN RESMI TERSEGEL KRIPTOGRAFI</span>
                <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight mt-0.5">Menu Lampiran Surat</h1>
                <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">
                    Unggah lampiran <strong class="text-slate-800">khusus PDF</strong> yang terhubung langsung ke surat resmi, otomatis dikompres agar ringan, dan disegel tanda verifikasi kriptografi Ed25519.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.arsip') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-bold transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                    <span>Kembali ke Arsip Surat</span>
                </a>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Total Lampiran PDF</span>
                <p class="text-3xl font-black text-slate-900 mt-1.5">{{ $totalAttachments }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Semua terverifikasi Ed25519 + SHA-256</p>
            </div>
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm border-l-4 border-l-emerald-500">
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">Surat Terhubung</span>
                <p class="text-3xl font-black text-slate-900 mt-1.5">{{ $connectedLettersCount }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Dari {{ $documents->count() }} surat tersedia</p>
            </div>
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm border-l-4 border-l-lime-400">
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-600">Kompresi Penyimpanan</span>
                <p class="text-3xl font-black text-slate-900 mt-1.5">
                    {{ \App\Models\DocumentAttachment::formatBytes($totalCompressedBytes) }}
                </p>
                <p class="text-[11px] text-emerald-600 font-bold mt-1">
                    @if($totalSavedBytes > 0)
                        Hemat {{ \App\Models\DocumentAttachment::formatBytes($totalSavedBytes) }} (-{{ $totalSavedPercent }}%) dari ukuran asli
                    @else
                        Kompresi aktif otomatis di setiap unggahan
                    @endif
                </p>
            </div>
        </div>

        {{-- Form Tambah Lampiran (PDF ONLY) --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="bg-slate-900 px-6 sm:px-8 py-5 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-lime-400">TAMBAH LAMPIRAN BARU</span>
                    <h2 class="text-lg font-black tracking-tight mt-0.5">Hubungkan Lampiran PDF ke Surat</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/20 text-red-300 border border-red-400/30 text-[10px] font-black uppercase tracking-wider">
                        PDF ONLY
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-black uppercase tracking-wider">
                        Auto-Kompres + Ed25519 QR
                    </span>
                </div>
            </div>

            <form action="{{ route('attachments.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6" id="attachmentUploadForm">
                @csrf
                @if($selectedDocumentId)
                    <input type="hidden" name="keep_filter" value="1">
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Pilih Surat Induk --}}
                    <div>
                        <label for="document_id" class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            Konek ke Surat Mana <span class="text-red-500">*</span>
                        </label>
                        <select name="document_id" id="document_id" required
                                class="w-full rounded-2xl border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 py-3.5 px-4 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Surat Induk --</option>
                            @foreach($documents as $doc)
                                <option value="{{ $doc->id }}" @selected((int) old('document_id', $selectedDocumentId) === (int) $doc->id)>
                                    {{ $doc->letter_number ? '[' . $doc->letter_number . '] ' : '' }}{{ $doc->title }} ({{ $doc->doc_type }})
                                </option>
                            @endforeach
                        </select>
                        @if($documents->isEmpty())
                            <p class="text-[11px] text-amber-600 font-semibold mt-1.5">
                                Belum ada surat di ruang kerja Anda. <a href="{{ route('letters.create') }}" class="underline font-bold">Buat surat terlebih dahulu →</a>
                            </p>
                        @endif
                    </div>

                    {{-- Judul Lampiran --}}
                    <div>
                        <label for="title" class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            Judul / Nama Lampiran <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required
                               placeholder="Contoh: Lampiran I - Daftar Peserta Kegiatan"
                               class="w-full rounded-2xl border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 py-3.5 px-4 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>

                {{-- Keterangan Opsional --}}
                <div>
                    <label for="description" class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">
                        Keterangan Tambahan (Opsional)
                    </label>
                    <input type="text" name="description" id="description" value="{{ old('description') }}"
                           placeholder="Catatan singkat isi lampiran..."
                           class="w-full rounded-2xl border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 py-3 px-4 focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                {{-- Upload Area PDF ONLY --}}
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">
                        File Lampiran (Hanya PDF) <span class="text-red-500">*</span>
                    </label>
                    <div id="pdfDropZone" class="relative border-2 border-dashed border-slate-300 hover:border-emerald-500 bg-slate-50/80 hover:bg-emerald-50/40 rounded-2xl p-8 text-center transition cursor-pointer">
                        <input type="file" name="file" id="attachmentPdfInput" accept=".pdf,application/pdf" required
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <div class="space-y-2 pointer-events-none">
                            <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 shadow-sm mx-auto flex items-center justify-center text-slate-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            </div>
                            <p id="attachmentFileLabel" class="text-sm font-bold text-slate-700">Klik atau seret file PDF lampiran ke sini</p>
                            <p class="text-[11px] text-slate-400 font-semibold">
                                Hanya menerima format <span class="text-red-600 font-black">.PDF</span> (Maks. 20 MB) • Otomatis dikompres &amp; distempel QR Verifikasi Kriptografi
                            </p>
                        </div>
                    </div>
                    <p id="pdfClientError" class="hidden mt-2 text-xs font-bold text-red-600"></p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                    <div class="text-[11px] text-slate-500 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Setiap halaman lampiran akan dikunci dengan Page-Lock Chain SHA-256 &amp; QR Ed25519.</span>
                    </div>
                    <button type="submit" id="submitAttachmentBtn"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-2xl bg-slate-900 hover:bg-lime-400 text-white hover:text-slate-950 font-black text-xs uppercase tracking-widest shadow-lg transition disabled:opacity-50"
                            @disabled($documents->isEmpty())>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Kompres &amp; Segel Lampiran</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Filter & Pencarian Daftar Lampiran --}}
        <form method="GET" action="{{ route('attachments.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Cari judul lampiran, nama file, atau nomor surat..."
                       class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-emerald-500 focus:ring-emerald-500">
            </div>
            <div class="md:col-span-5">
                <select name="document_id" class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Surat Induk ({{ $documents->count() }} Surat)</option>
                    @foreach($documents as $doc)
                        <option value="{{ $doc->id }}" @selected((int) $selectedDocumentId === (int) $doc->id)>
                            {{ $doc->letter_number ? '[' . $doc->letter_number . '] ' : '' }}{{ $doc->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-black uppercase tracking-wider transition">
                    Filter
                </button>
                @if($search !== '' || $selectedDocumentId)
                    <a href="{{ route('attachments.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>

        {{-- Tabel Daftar Lampiran --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100">
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Lampiran &amp; Kompresi</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Terhubung ke Surat</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Verifikasi Kriptografi</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attachments as $att)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-6 py-5 align-top">
                                    <div class="flex items-start gap-3.5">
                                        <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 border border-red-100 flex items-center justify-center shrink-0 font-black text-[10px]">
                                            PDF
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-black text-slate-900 leading-snug">{{ $att->title }}</p>
                                            @if($att->description)
                                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $att->description }}</p>
                                            @endif
                                            <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[10px] font-bold text-slate-400">
                                                <span>{{ $att->total_pages }} Hal</span>
                                                <span>•</span>
                                                <span>
                                                    {{ \App\Models\DocumentAttachment::formatBytes($att->original_size_bytes) }}
                                                    →
                                                    <strong class="text-slate-700">{{ \App\Models\DocumentAttachment::formatBytes($att->compressed_size_bytes) }}</strong>
                                                </span>
                                                @if($att->compression_savings_percent > 0)
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-black">
                                                        -{{ $att->compression_savings_percent }}%
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-black">
                                                        Optimal
                                                    </span>
                                                @endif
                                                <span>•</span>
                                                <span>{{ $att->created_at->translatedFormat('d M Y H:i') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-5 align-top">
                                    @if($att->document)
                                        <div class="space-y-1">
                                            <a href="{{ route('attachments.index', ['document_id' => $att->document->id]) }}"
                                               class="text-xs font-black text-slate-900 hover:text-emerald-600 transition block">
                                                {{ $att->document->title }}
                                            </a>
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                                @if($att->document->letter_number)
                                                    <span class="font-mono px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">{{ $att->document->letter_number }}</span>
                                                @endif
                                                <span class="text-slate-400 uppercase">{{ $att->document->doc_type }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Surat tidak tersedia</span>
                                    @endif
                                </td>

                                <td class="px-6 py-5 align-top">
                                    <div class="space-y-1.5">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase tracking-wider">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Ed25519 Verified
                                        </span>
                                        <div class="text-[10px] font-mono text-slate-500">
                                            Root: <strong class="text-slate-700">{{ strtoupper(substr($att->chain_root_hash, 0, 14)) }}…</strong>
                                        </div>
                                        <a href="{{ route('verify.attachment', $att->verification_token) }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[10px] font-extrabold text-emerald-700 hover:underline">
                                            <span>Buka Halaman Verifikasi →</span>
                                        </a>
                                    </div>
                                </td>

                                <td class="px-6 py-5 align-top text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('attachments.download', $att->id) }}"
                                           title="Unduh PDF Lampiran (Terkompresi & Tersegel Kriptografi)"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-lime-400 text-white hover:text-slate-950 text-[10px] font-black uppercase tracking-wider transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Unduh PDF</span>
                                        </a>

                                        <button type="button"
                                                onclick="copyVerifyLink('{{ route('verify.attachment', $att->verification_token) }}', this)"
                                                title="Salin Tautan Verifikasi"
                                                class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 hover:bg-emerald-100 text-slate-600 hover:text-emerald-700 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        </button>

                                        @if($att->canBeManagedBy(auth()->user()))
                                            <form action="{{ route('attachments.destroy', $att->id) }}" method="POST"
                                                  onsubmit="return confirm('Hapus lampiran &quot;{{ addslashes($att->title) }}&quot; secara permanen?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Lampiran"
                                                        class="w-9 h-9 flex items-center justify-center rounded-xl bg-red-50 hover:bg-red-100 text-red-500 hover:text-red-700 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-14 text-center">
                                    <p class="text-sm font-bold text-slate-500">Belum ada lampiran PDF yang tersimpan.</p>
                                    <p class="text-xs text-slate-400 mt-1">Pilih surat di formulir atas dan unggah file PDF lampiran untuk mulai menyegel.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attachments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $attachments->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('attachmentPdfInput');
            const label = document.getElementById('attachmentFileLabel');
            const errBox = document.getElementById('pdfClientError');
            const dropZone = document.getElementById('pdfDropZone');

            if (input) {
                input.addEventListener('change', function () {
                    errBox.classList.add('hidden');
                    errBox.textContent = '';

                    const file = this.files[0];
                    if (!file) {
                        label.textContent = 'Klik atau seret file PDF lampiran ke sini';
                        return;
                    }

                    const isPdfName = file.name.toLowerCase().endsWith('.pdf');
                    const isPdfMime = file.type === 'application/pdf' || file.type === 'application/x-pdf' || file.type === '';

                    if (!isPdfName || !isPdfMime) {
                        this.value = '';
                        label.textContent = 'Klik atau seret file PDF lampiran ke sini';
                        errBox.textContent = 'Ditolak: Hanya file PDF (.pdf) yang diperbolehkan untuk lampiran!';
                        errBox.classList.remove('hidden');
                        dropZone.classList.add('border-red-400', 'bg-red-50/40');
                        setTimeout(() => dropZone.classList.remove('border-red-400', 'bg-red-50/40'), 2500);
                        return;
                    }

                    const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                    label.textContent = `File PDF Terpilih: ${file.name} (${sizeMb} MB)`;
                    label.classList.add('text-emerald-700');
                });
            }
        })();

        function copyVerifyLink(url, btn) {
            navigator.clipboard?.writeText(url).then(() => {
                const orig = btn.innerHTML;
                btn.innerHTML = '<span class="text-[10px] font-black text-emerald-700">OK</span>';
                setTimeout(() => { btn.innerHTML = orig; }, 1500);
            });
        }
    </script>
</x-app-layout>
