<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-3xl mx-auto px-4">

            @if(session('error'))
                <div class="mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 rounded-r-xl shadow-sm">
                    <p class="font-bold">Perhatian</p>
                    <p class="text-sm">{{ session('error') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-xl shadow-sm">
                    <p class="font-bold text-sm mb-1">Periksa kembali data unggahan Anda:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5 font-semibold">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-[2.5rem] shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-black p-8 text-white">
                    <h2 class="text-2xl font-black italic tracking-tighter">UPLOAD CENTER</h2>
                    <p class="text-gray-400 text-xs tracking-widest uppercase">Yota Adiwidya Center • Secure Verification</p>
                </div>

                <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
                    @csrf

                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Judul Dokumen</label>
                        <input type="text" name="title" value="{{ old('title') }}" required
                            class="w-full border-gray-100 bg-gray-50 rounded-2xl focus:ring-4 focus:ring-lime-500/20 focus:border-lime-500 py-4 px-6 transition-all font-bold text-gray-700">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Penandatangan</label>
                            <select name="official_id" required class="w-full border-gray-100 bg-gray-50 rounded-2xl py-4 px-6">
                                <option value="">Pilih Pejabat...</option>
                                @foreach($officials as $of)
                                    <option value="{{ $of->id }}" @selected((int) old('official_id', $myOfficial?->id) === (int) $of->id)>{{ $of->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Jenis Dokumen</label>
<select name="doc_type" required class="w-full border-gray-100 bg-gray-50 rounded-2xl py-4 px-6">
    <option value="">-- Pilih Jenis Dokumen --</option>

    <!-- Dokumen Utama -->
    <option value="Surat Keputusan">Surat Keputusan (SK)</option>
    <option value="MOU">Memorandum of Understanding (MoU)</option>
    <option value="Perjanjian Kerja Sama">Perjanjian Kerja Sama (PKS)</option>

    <!-- Jenis Surat Umum -->
    <option value="Surat Resmi">Surat Resmi</option>
    <option value="Surat Undangan">Surat Undangan</option>
    <option value="Surat Pemberitahuan">Surat Pemberitahuan</option>
    <option value="Surat Himbauan">Surat Himbauan</option>
    <option value="Surat Edaran">Surat Edaran</option>
    <option value="Surat Permohonan">Surat Permohonan</option>
    <option value="Surat Pengantar">Surat Pengantar</option>

    <!-- Surat Dukungan & Rekomendasi -->
    <option value="Surat Dukungan">Surat Dukungan</option>
    <option value="Surat Rekomendasi">Surat Rekomendasi</option>
    <option value="Surat Pernyataan">Surat Pernyataan</option>

    <!-- Operasional -->
    <option value="Surat Tugas">Surat Tugas</option>
    <option value="Surat Perintah">Surat Perintah</option>
    <option value="Surat Keterangan">Surat Keterangan</option>
    <option value="Surat Izin">Surat Izin</option>

    <!-- Dokumen Lain -->
    <option value="Sertifikat">Sertifikat Resmi</option>
    <option value="Berita Acara">Berita Acara</option>
    <option value="Laporan">Laporan</option>
    <option value="Proposal">Proposal</option>
    <option value="Notulen Rapat">Notulen Rapat</option>

    <!-- Lainnya -->
    <option value="Lainnya">Lainnya</option>
</select>
                        </div>
                    </div>

                    <div class="relative">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 text-center">Seret File PDF ke Sini</label>
                        <div class="border-4 border-dashed border-gray-100 hover:border-lime-400 bg-gray-50/50 hover:bg-lime-50 rounded-[2rem] p-12 text-center transition-all group relative">
                            <input type="file" name="file" id="pdfFile" class="absolute inset-0 opacity-0 cursor-pointer" accept="application/pdf" required>

                            <div class="space-y-4">
                                <div class="w-16 h-16 bg-white rounded-2xl shadow-sm mx-auto flex items-center justify-center text-gray-400 group-hover:text-lime-500 transition-colors">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                </div>
                                <p class="text-sm font-bold text-gray-500" id="fileNameDisplay">Klik untuk telusuri atau drop file PDF</p>
                                <p class="text-[10px] text-gray-400 uppercase tracking-tighter font-black">Support: Portrait, Landscape, A3, Legal (Max 20MB)</p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-black hover:bg-lime-500 text-white hover:text-black font-black py-5 rounded-2xl shadow-2xl transition-all uppercase tracking-widest">
                        Proses Dokumen ➔
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Script sederhana untuk menampilkan nama file saat dipilih
        document.getElementById('pdfFile').addEventListener('change', function(e) {
            let fileName = e.target.files[0].name;
            document.getElementById('fileNameDisplay').innerText = "File Terpilih: " + fileName;
            document.getElementById('fileNameDisplay').classList.add('text-lime-600');
        });
    </script>
</x-app-layout>
