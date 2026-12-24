<x-app-layout>
    <div class="py-12 bg-slate-950 min-h-screen text-slate-200">
        <style>
            .security-vault-card {
                background: linear-gradient(145deg, rgba(15, 23, 42, 0.6), rgba(0, 0, 0, 0.8));
                backdrop-filter: blur(20px);
                border: 1px solid rgba(255, 255, 255, 0.1);
            }
            .mode-selector input:checked + .mode-label {
                background: #1aed0e;
                color: #000;
                box-shadow: 0 0 20px rgba(26, 237, 14, 0.4);
                border-color: #1aed0e;
            }
            .upload-zone {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .upload-zone:hover {
                border-color: #1aed0e;
                background: rgba(26, 237, 14, 0.05);
            }
            .btn-seal {
                background: #fff;
                color: #000;
                transition: all 0.4s;
            }
            .btn-seal:hover:not(:disabled) {
                background: #1aed0e;
                transform: scale(1.02);
                box-shadow: 0 10px 30px rgba(26, 237, 14, 0.3);
            }
            .btn-seal:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }
            .status-badge {
                animation: pulse-glow 2s infinite;
            }
            @keyframes pulse-glow {
                0%, 100% { box-shadow: 0 0 5px rgba(26, 237, 14, 0.2); }
                50% { box-shadow: 0 0 15px rgba(26, 237, 14, 0.5); }
            }
        </style>

        <div class="max-w-4xl mx-auto px-4">
            {{-- Header Section --}}
            <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <h1 class="text-4xl font-black text-white italic tracking-tighter">
                        STAGE 2: <span class="text-lime-400">ULTRA SEAL</span>
                    </h1>
                    <p class="text-slate-500 font-mono text-[10px] uppercase tracking-[0.4em] mt-1">
                        Cryptographic Watermark Authorization
                    </p>
                </div>
                <div class="status-badge px-6 py-2 bg-lime-500/10 border border-lime-500/50 rounded-2xl">
                    <span class="text-lime-400 text-xs font-black uppercase tracking-widest animate-pulse">
                        ● System Ready
                    </span>
                </div>
            </div>

            {{-- Alert Handling --}}
            @if(session('error'))
                <div class="mb-6 p-4 bg-red-500/10 border border-red-500/50 rounded-2xl text-red-400 text-xs font-bold uppercase tracking-widest">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('documents.process-step-2', $document->id) }}" method="POST" enctype="multipart/form-data" id="sealForm">
                @csrf
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                    {{-- Left Sidebar: Info --}}
                    <div class="space-y-6">
                        <div class="security-vault-card p-6 rounded-[2.5rem]">
                            <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest">Target Document</label>
                            <p class="text-white font-bold truncate mt-1">{{ $document->title }}</p>

                            <div class="my-6 border-t border-white/5"></div>

                            <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest">Current Security</label>
                            <div class="mt-2 flex items-center gap-2">
                                <div class="w-2 h-2 {{ $document->status == 'ultra_secret' ? 'bg-lime-500' : 'bg-blue-500' }} rounded-full"></div>
                                <p class="{{ $document->status == 'ultra_secret' ? 'text-lime-400' : 'text-blue-400' }} font-mono text-xs font-bold uppercase">
                                    {{ str_replace('_', ' ', $document->status) }}
                                </p>
                            </div>
                        </div>

                        <div class="p-6 bg-amber-500/5 border border-amber-500/20 rounded-[2rem]">
                            <h4 class="text-amber-500 text-[10px] font-black uppercase mb-2">Security Protocol</h4>
                            <p class="text-amber-200/60 text-[10px] leading-relaxed italic font-medium">
                                Tahap ini akan menyisipkan watermark kriptografi permanen ke dalam struktur PDF. Pastikan file yang diproses adalah versi asli dari Tahap 1.
                            </p>
                        </div>
                    </div>

                    {{-- Right Content: Action --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="security-vault-card p-8 rounded-[3rem]">

                            <div class="mb-8">
                                <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest block mb-4">Pilih Sumber Dokumen</label>
                                <div class="grid grid-cols-2 gap-4 mode-selector">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="source_mode" value="system" class="hidden" checked onchange="toggleUpload(false)">
                                        <div class="mode-label p-4 rounded-2xl border border-white/10 text-center text-xs font-bold transition-all bg-white/5">
                                            Sistem (Otomatis)
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="source_mode" value="upload" class="hidden" onchange="toggleUpload(true)">
                                        <div class="mode-label p-4 rounded-2xl border border-white/10 text-center text-xs font-bold transition-all bg-white/5">
                                            Upload Manual
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Mode Upload --}}
                            <div id="uploadArea" class="hidden space-y-4">
                                <div class="upload-zone relative group border-2 border-dashed border-white/10 rounded-[2rem] p-12 text-center cursor-pointer">
                                    <input type="file" name="reupload_file" id="reuploadFile" class="absolute inset-0 opacity-0 cursor-pointer" accept="application/pdf">
                                    <div id="uploadPlaceholder">
                                        <div class="w-16 h-16 bg-white/5 rounded-2xl mx-auto mb-4 flex items-center justify-center text-slate-500 group-hover:text-lime-400 transition-colors">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                        </div>
                                        <p class="text-white text-xs font-bold uppercase tracking-tighter">Klik untuk cari file</p>
                                        <p class="text-[9px] text-slate-500 mt-1 uppercase">PDF hasil Tahap 1 (Max 20MB)</p>
                                    </div>
                                    <p id="fileName" class="hidden font-mono text-lime-400 font-bold text-xs break-all"></p>
                                </div>
                            </div>

                            {{-- Mode System --}}
                            <div id="systemFileInfo" class="p-6 bg-lime-500/5 border border-lime-500/10 rounded-2xl flex items-center gap-4">
                                <div class="w-10 h-10 bg-lime-500/20 rounded-xl flex items-center justify-center text-lime-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </div>
                                <div class="overflow-hidden">
                                    <p class="text-[10px] text-lime-500 font-black uppercase">File Terdeteksi di Server</p>
                                    <p class="text-xs text-slate-300 italic truncate">"{{ basename($document->signed_file_path) }}"</p>
                                </div>
                            </div>

                            <button type="submit" id="submitBtn" class="btn-seal mt-8 w-full py-5 rounded-2xl font-black uppercase tracking-[0.2em] text-xs transition-all flex items-center justify-center gap-3">
                                <span id="btnText">Execute Final Encryption</span>
                                <svg id="btnIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleUpload(show) {
            const uploadArea = document.getElementById('uploadArea');
            const systemInfo = document.getElementById('systemFileInfo');
            const fileInput = document.getElementById('reuploadFile');

            if (show) {
                uploadArea.classList.remove('hidden');
                systemInfo.classList.add('hidden');
            } else {
                uploadArea.classList.add('hidden');
                systemInfo.classList.remove('hidden');
                fileInput.value = ''; // Reset file input
                document.getElementById('uploadPlaceholder').classList.remove('hidden');
                document.getElementById('fileName').classList.add('hidden');
            }
        }

        document.getElementById('reuploadFile').onchange = function() {
            const placeholder = document.getElementById('uploadPlaceholder');
            const fileNameDisplay = document.getElementById('fileName');
            if(this.files.length > 0) {
                placeholder.classList.add('hidden');
                fileNameDisplay.classList.remove('hidden');
                fileNameDisplay.innerText = "READY: " + this.files[0].name;
            }
        };

        // Loading State logic
        document.getElementById('sealForm').onsubmit = function() {
            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');

            btn.disabled = true;
            btnText.innerText = "PROCESSING ENCRYPTION...";
            btnIcon.classList.add('animate-spin');
            btnIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>`;
        };
    </script>
</x-app-layout>
