<x-app-layout>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <style>
        .letter-sheet {
            font-family: "Times New Roman", Times, Georgia, serif;
        }
        .ql-toolbar.ql-snow {
            border-radius: 14px 14px 0 0;
            border-color: #e2e8f0;
            background: #f8fafc;
        }
        .ql-container.ql-snow {
            border-radius: 0 0 14px 14px;
            border-color: #e2e8f0;
            min-height: 360px;
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 15px;
            line-height: 1.6;
        }
        .ql-editor p {
            margin-bottom: 10px;
        }
        .tpl-card {
            transition: all 0.18s ease;
        }
        .tpl-card:hover {
            border-color: #84cc16;
            background: #f7fee7;
        }
        .tpl-card.active {
            border-color: #10b981;
            background: #ecfdf5;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.12);
        }
    </style>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">PENYUSUNAN SURAT RESMI TERPADU</span>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight mt-0.5">Buat Surat Resmi Otomatis</h1>
                    <p class="text-xs text-slate-500 mt-1">Pilih dari <strong>{{ count($templates) }} templat surat resmi</strong>, susun isi naskah dengan editor pengolah kata, dan hasilkan PDF A4 berstandar kop resmi Yota Adiwidya Center.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('documents.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Upload PDF Manual</span>
                    </a>
                    <a href="{{ route('admin.arsip') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-xs font-bold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        <span>Arsip Surat</span>
                    </a>
                </div>
            </div>

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    <div class="font-black uppercase">Periksa kembali input surat:</div>
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- SIDEBAR KIRI: PERPUSTAKAAN 18 TEMPLATE SURAT --}}
                <div class="lg:col-span-4 xl:col-span-3 bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden lg:sticky lg:top-6">
                    <div class="bg-slate-900 px-5 py-4 text-white">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-black inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-lime-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <span>Perpustakaan Template</span>
                            </h2>
                            <span class="px-2 py-0.5 rounded-full bg-lime-400 text-slate-950 text-[10px] font-black">{{ count($templates) }} Siap Pakai</span>
                        </div>
                        <input type="text" id="templateSearch" placeholder="Cari templat surat (misal: izin, undangan, SK)..."
                               class="mt-3 w-full rounded-xl bg-slate-800 border-slate-700 text-xs text-white placeholder-slate-400 focus:border-lime-400 focus:ring-lime-400">
                        <div class="mt-2.5 flex flex-wrap gap-1.5" id="categoryFilters">
                            <button type="button" onclick="filterCategory('all', this)" class="cat-pill px-2.5 py-1 rounded-lg bg-lime-400 text-slate-950 text-[10px] font-black">Semua</button>
                            @foreach(collect($templates)->pluck('category')->unique() as $cat)
                                <button type="button" onclick="filterCategory(@js($cat), this)" class="cat-pill px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-[10px] font-bold">{{ explode(' ', $cat)[0] }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="p-3 max-h-[64vh] overflow-y-auto space-y-2" id="templateList">
                        {{-- Template Kosong --}}
                        <button type="button" onclick="applyBlankTemplate()"
                                class="tpl-card w-full text-left p-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Mulai Kosong</div>
                            <div class="text-xs font-bold text-slate-800 mt-0.5">Surat Kosong (Tulis Bebas)</div>
                        </button>

                        @foreach($templates as $tpl)
                            <button type="button"
                                    class="tpl-card w-full text-left p-3 rounded-2xl border border-slate-200 bg-white"
                                    data-tpl-id="{{ $tpl['id'] }}"
                                    data-category="{{ $tpl['category'] }}"
                                    data-search="{{ strtolower($tpl['name'] . ' ' . $tpl['category'] . ' ' . $tpl['doc_type']) }}"
                                    onclick="applyTemplate('{{ $tpl['id'] }}')">
                                <div class="text-[9.5px] font-black uppercase tracking-wider text-emerald-600">{{ $tpl['category'] }}</div>
                                <div class="text-xs font-bold text-slate-900 mt-0.5 leading-snug">{{ $tpl['name'] }}</div>
                                <div class="text-[10px] text-slate-400 mt-1">{{ $tpl['doc_type'] }} • Kode {{ $tpl['code_segment'] }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- AREA UTAMA: FORM & WORD-LIKE EDITOR DI ATAS KOP RESMI YOTA --}}
                <div class="lg:col-span-8 xl:col-span-9">
                    <form id="letterForm" method="POST" action="{{ route('letters.store') }}" class="space-y-6">
                        @csrf
                        <input type="hidden" name="body_html" id="bodyHtmlInput">
                        <input type="hidden" name="submit_mode" id="submitModeInput" value="sign">

                        {{-- Kartu Kertas A4 Visual --}}
                        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-lg overflow-hidden">

                            {{-- Preview Kop Surat di Atas Kertas --}}
                            <div class="px-8 py-5 border-b border-slate-100 bg-gradient-to-r from-emerald-50/40 via-white to-white flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    @if(file_exists(public_path('logo-yota.png')))
                                        <img src="{{ asset('logo-yota.png') }}" alt="Logo YOTA" class="h-12 w-auto">
                                    @endif
                                    <div>
                                        <div class="text-lg font-black text-teal-800 leading-tight">Yota Adiwidya Center</div>
                                        <div class="text-[10px] font-bold text-slate-500">Yayasan Yota Wujudkan Asa • Format Resmi A4</div>
                                    </div>
                                </div>

                                {{-- Kota & Tanggal --}}
                                <div class="flex items-center gap-2">
                                    <input type="text" name="city" id="cityInput" value="{{ old('city', 'Bandung') }}" required
                                           class="w-28 rounded-xl border-slate-200 bg-slate-50 text-xs font-bold text-slate-700">
                                    <input type="date" name="letter_date" id="letterDateInput" value="{{ old('letter_date', $todayIso) }}" required
                                           onchange="syncNomorSurat()"
                                           class="rounded-xl border-slate-200 bg-slate-50 text-xs font-bold text-slate-700">
                                </div>
                            </div>

                            <div class="p-6 sm:p-8 space-y-6">

                                {{-- Nomor Surat Otomatis, Lampiran, Perihal, Jenis Dokumen --}}
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 bg-slate-50/80 p-5 rounded-2xl border border-slate-200/70">
                                    <div class="md:col-span-3">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">No. Urut</label>
                                        <input type="text" id="seqInput" value="{{ $nextSeq }}" oninput="syncNomorSurat()"
                                               class="w-full rounded-xl border-slate-200 bg-white text-xs font-mono font-bold">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Kode Bidang</label>
                                        <input type="text" id="codeInput" value="B/ADM" oninput="syncNomorSurat()"
                                               class="w-full rounded-xl border-slate-200 bg-white text-xs font-mono font-bold">
                                    </div>
                                    <div class="md:col-span-6">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-emerald-700 mb-1">Nomor Surat Final (Otomatis Romawi &amp; Tahun)</label>
                                        <input type="text" name="nomor_surat" id="nomorSuratInput"
                                               value="{{ old('nomor_surat', $nextSeq . '/YAC/B/ADM/' . $romanMonth . '/' . $year) }}" required
                                               class="w-full rounded-xl border-emerald-200 bg-emerald-50/40 text-xs font-mono font-black text-slate-900">
                                    </div>

                                    <div class="md:col-span-4">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Lampiran</label>
                                        <input type="text" name="lampiran" id="lampiranInput" value="{{ old('lampiran', '-') }}"
                                               placeholder="-"
                                               class="w-full rounded-xl border-slate-200 bg-white text-xs font-semibold">
                                    </div>
                                    <div class="md:col-span-4">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Jenis Dokumen</label>
                                        <select name="doc_type" id="docTypeInput" required class="w-full rounded-xl border-slate-200 bg-white text-xs font-semibold">
                                            @foreach(['Surat Resmi', 'Surat Keputusan', 'MOU', 'Perjanjian Kerja Sama', 'Surat Undangan', 'Surat Permohonan', 'Surat Tugas', 'Surat Perintah', 'Surat Keterangan', 'Surat Rekomendasi', 'Surat Izin', 'Surat Edaran', 'Surat Pengantar', 'Surat Pernyataan', 'Berita Acara', 'Lainnya'] as $dt)
                                                <option value="{{ $dt }}" {{ old('doc_type', 'Surat Resmi') === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-12">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Perihal</label>
                                        <input type="text" name="perihal" id="perihalInput" value="{{ old('perihal') }}" required
                                               placeholder="Contoh: Tanggapan dan Penerimaan Prinsip Penawaran Kolaborasi"
                                               class="w-full rounded-xl border-slate-200 bg-white text-sm font-bold text-slate-900">
                                    </div>
                                </div>

                                {{-- Kepada Yth & Salam Pembuka --}}
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                    <div class="md:col-span-6">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Kepada Yth. (Yang Dituju)</label>
                                        <textarea name="recipient" id="recipientInput" rows="2" required
                                                  placeholder="Pimpinan Bumiwarga Indonesia"
                                                  class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">{{ old('recipient') }}</textarea>
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Tempat Tujuan</label>
                                        <input type="text" name="recipient_place" id="recipientPlaceInput" value="{{ old('recipient_place', 'Di tempat') }}"
                                               class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Salam Pembuka</label>
                                        <input type="text" name="salutation" id="salutationInput" value="{{ old('salutation', 'Salam Inovasi dan Pengetahuan,') }}"
                                               class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">
                                    </div>
                                </div>

                                {{-- WORD-LIKE RICH TEXT EDITOR UNTUK ISI SURAT --}}
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <label class="text-[10px] font-black uppercase tracking-widest text-slate-500">
                                            Isi Surat (Rich Text Editor — Otomatis Justify &amp; Rapih di PDF)
                                        </label>
                                        <button type="button" onclick="insertInfoTable()"
                                                class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-extrabold">
                                            + Sisipkan Blok Hari/Tanggal/Tempat
                                        </button>
                                    </div>
                                    <div id="quillEditor"></div>
                                </div>

                                {{-- Blok Penandatangan (NAMA & JABATAN) --}}
                                <div class="bg-slate-50/80 p-5 rounded-2xl border border-slate-200/70 grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Pilih Profil Pejabat</label>
                                        <select name="official_id" id="officialSelect" onchange="syncOfficialFields(this)"
                                                class="w-full rounded-xl border-slate-200 bg-white text-xs font-semibold">
                                            <option value="">-- Isi Manual / Akun Saya --</option>
                                            @foreach($officials as $of)
                                                <option value="{{ $of->id }}"
                                                        data-name="{{ $of->name }}"
                                                        data-pos="{{ $of->position }}"
                                                        {{ (int) old('official_id', $myOfficial?->id) === (int) $of->id ? 'selected' : '' }}>
                                                    {{ $of->name }} {{ $of->position ? '(' . $of->position . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Nama Penandatangan (Tercetak Tebal &amp; Garis Bawah)</label>
                                        <input type="text" name="signer_name" id="signerNameInput" value="{{ old('signer_name', $defaultSigner) }}" required
                                               class="w-full rounded-xl border-slate-200 bg-white text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Jabatan Penandatangan</label>
                                        <input type="text" name="signer_position" id="signerPositionInput" value="{{ old('signer_position', $defaultPos) }}" required
                                               class="w-full rounded-xl border-slate-200 bg-white text-xs font-semibold">
                                    </div>
                                </div>

                                {{-- Footer Preview Strip --}}
                                <div class="rounded-2xl bg-[#dce6cf] border-t-4 border-[#6b9e4b] px-5 py-3 text-[10px] text-slate-700 leading-relaxed">
                                    <div class="font-black text-slate-900">YAYASAN YOTA WUJUDKAN ASA • AHU-0024699.AH.01.04.Tahun 2025</div>
                                    <div>KOMPLEK BUMI PANYILEUKAN BLOK P8 NO.1 RT. 001 RW. 009, CIPADUNG KIDUL, PANYILEUKAN, KOTA BANDUNG, JAWA BARAT</div>
                                    <div class="font-semibold">Telp. +62 851-1771-3303 | Email: yotaadiwidyacenter@gmail.com | Website: www.Siyota.org</div>
                                </div>

                            </div>
                        </div>

                        {{-- Sticky Action Bar --}}
                        <div class="sticky bottom-4 z-30 bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl p-3.5 shadow-2xl flex flex-wrap items-center justify-between gap-3">
                            <div class="text-[11px] text-slate-500 font-semibold hidden sm:flex items-center gap-2 pl-2">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>Format A4 Resmi • Kop &amp; Border Yayasan • Kompresi PDF Aktif</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 ml-auto w-full sm:w-auto justify-end">
                                <button type="button" onclick="previewPdf()"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-black text-xs uppercase tracking-wider transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Preview PDF</span>
                                </button>

                                <button type="button" onclick="submitLetter('download')"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-black text-xs uppercase tracking-wider transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh PDF</span>
                                </button>

                                <button type="button" onclick="submitLetter('sign')"
                                        class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-xl bg-lime-400 hover:bg-lime-300 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>Buat PDF &amp; Lanjut E-TTD</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    <script>
        const TEMPLATES = @json($templates);
        const ROMAN_MONTHS = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];

        // Inisialisasi Word-like Rich Text Editor (Quill 2)
        const quill = new Quill('#quillEditor', {
            theme: 'snow',
            placeholder: 'Ketik isi surat resmi di sini atau pilih salah satu dari {{ count($templates) }} template di sebelah kiri...',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    [{ 'indent': '-1' }, { 'indent': '+1' }],
                    ['blockquote'],
                    ['clean']
                ]
            }
        });

        // Muat old('body_html') atau template pertama saat halaman dibuka
        const initialOldHtml = @json(old('body_html'));
        if (initialOldHtml) {
            quill.clipboard.dangerouslyPasteHTML(initialOldHtml);
        } else if (TEMPLATES.length > 0) {
            applyTemplate(TEMPLATES[0].id);
        }

        function syncNomorSurat() {
            const seq = (document.getElementById('seqInput').value || '0001').trim();
            const code = (document.getElementById('codeInput').value || 'B/ADM').trim();
            const dateStr = document.getElementById('letterDateInput').value;
            let monthIdx = new Date().getMonth();
            let year = new Date().getFullYear();

            if (dateStr) {
                const parts = dateStr.split('-');
                if (parts.length === 3) {
                    year = parseInt(parts[0], 10);
                    monthIdx = Math.max(0, Math.min(11, parseInt(parts[1], 10) - 1));
                }
            }
            const roman = ROMAN_MONTHS[monthIdx] || 'I';
            document.getElementById('nomorSuratInput').value = `${seq}/YAC/${code}/${roman}/${year}`;
        }

        function applyTemplate(id) {
            const tpl = TEMPLATES.find(t => t.id === id);
            if (!tpl) return;

            document.getElementById('codeInput').value = tpl.code_segment || 'B/ADM';
            syncNomorSurat();

            document.getElementById('lampiranInput').value = tpl.lampiran || '-';
            document.getElementById('perihalInput').value = tpl.perihal || '';
            document.getElementById('recipientInput').value = tpl.tujuan || '';
            document.getElementById('docTypeInput').value = tpl.doc_type || 'Surat Resmi';

            quill.setContents([]);
            quill.clipboard.dangerouslyPasteHTML(tpl.body_html || '');

            document.querySelectorAll('.tpl-card').forEach(el => {
                el.classList.toggle('active', el.dataset.tplId === id);
            });
        }

        function applyBlankTemplate() {
            document.getElementById('lampiranInput').value = '-';
            document.getElementById('perihalInput').value = '';
            document.getElementById('recipientInput').value = '';
            quill.setContents([]);
            document.querySelectorAll('.tpl-card').forEach(el => el.classList.remove('active'));
        }

        function syncOfficialFields(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('signerNameInput').value = opt.dataset.name || '';
            document.getElementById('signerPositionInput').value = opt.dataset.pos || '';
        }

        function insertInfoTable() {
            const range = quill.getSelection(true);
            const snippet = '<p><strong>Hari / Tanggal :</strong> [Hari, Tanggal Bulan Tahun]<br><strong>Waktu :</strong> [09.00 – 12.00 WIB]<br><strong>Tempat :</strong> [Lokasi / Zoom Meeting]<br><strong>Agenda :</strong> [Agenda Kegiatan]</p>';
            quill.clipboard.dangerouslyPasteHTML(range ? range.index : quill.getLength(), snippet);
        }

        // Filter kategori + pencarian real-time
        let activeCategory = 'all';

        function applyFilters() {
            const q = document.getElementById('templateSearch').value.toLowerCase().trim();
            document.querySelectorAll('#templateList [data-search]').forEach(btn => {
                const matchText = btn.dataset.search.includes(q);
                const matchCat = activeCategory === 'all' || btn.dataset.category === activeCategory;
                btn.style.display = (matchText && matchCat) ? '' : 'none';
            });
        }

        function filterCategory(cat, btnEl) {
            activeCategory = cat;
            document.querySelectorAll('#categoryFilters .cat-pill').forEach(p => {
                p.className = 'cat-pill px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-[10px] font-bold';
            });
            btnEl.className = 'cat-pill px-2.5 py-1 rounded-lg bg-lime-400 text-slate-950 text-[10px] font-black';
            applyFilters();
        }

        document.getElementById('templateSearch').addEventListener('input', applyFilters);

        function submitLetter(mode) {
            const html = quill.root.innerHTML;
            if (!html || html === '<p><br></p>') {
                alert('Isi surat belum diisi.');
                return;
            }
            document.getElementById('bodyHtmlInput').value = html;
            document.getElementById('submitModeInput').value = mode;
            const form = document.getElementById('letterForm');
            form.target = '_self';
            form.action = @json(route('letters.store'));
            form.submit();
        }

        function previewPdf() {
            const html = quill.root.innerHTML;
            document.getElementById('bodyHtmlInput').value = html;
            const form = document.getElementById('letterForm');
            form.target = '_blank';
            form.action = @json(route('letters.preview'));
            form.submit();
            setTimeout(() => {
                form.target = '_self';
                form.action = @json(route('letters.store'));
            }, 300);
        }
    </script>
</x-app-layout>
