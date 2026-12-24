<x-guest-layout>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .badge-verified {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            box-shadow: 0 10px 20px -5px rgba(34, 197, 94, 0.4);
        }

        .badge-invalid {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            box-shadow: 0 10px 20px -5px rgba(239, 68, 68, 0.4);
        }

        .btn-primary {
            background: #000000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-primary:hover {
            background: #27272a;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.3);
        }

        .id-code {
            font-family: 'JetBrains Mono', monospace;
            letter-spacing: 2px;
        }
    </style>

    <div class="min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="max-w-xl w-full glass-card rounded-[2.5rem] overflow-hidden shadow-[0_32px_64px_-15px_rgba(0,0,0,0.1)] border border-gray-100">

            <div class="relative p-8 text-center border-b border-gray-50">
                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-32 h-1 bg-gray-100 rounded-b-full"></div>

                @if($isValid)
                    <div class="badge-verified w-20 h-20 rounded-3xl flex items-center justify-center mx-auto mb-6 transform rotate-3 hover:rotate-0 transition-transform duration-500">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Authenticity Verified</h1>
                    <p class="text-green-600 font-semibold mt-2 flex items-center justify-center gap-2">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                        </span>
                        Dokumen Terverifikasi Aman
                    </p>
                @else
                    <div class="badge-invalid w-20 h-20 rounded-3xl flex items-center justify-center mx-auto mb-6 transform -rotate-3 hover:rotate-0 transition-transform duration-500">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Verification Failed</h1>
                    <p class="text-red-500 font-semibold mt-2">Peringatan: Integritas Dokumen Tidak Valid</p>
                @endif
            </div>

            <div class="p-8 sm:p-10 space-y-8">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400">ID Sertifikasi</span>
                        <p class="id-code text-gray-900 font-bold bg-gray-50 px-3 py-1 rounded-lg border border-gray-100 inline-block">
                            {{ strtoupper(substr($document->verification_token, 0, 8)) }}-{{ $document->id }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400">Klasifikasi Dokumen</span>
                        <p class="text-gray-900 font-bold italic">{{ $document->doc_type }}</p>
                    </div>
                </div>

                <div class="bg-gray-50/50 rounded-3xl p-6 border border-gray-100 space-y-4">
                    <div class="flex flex-col">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-1">Judul / Perihal Dokumen</span>
                        <p class="text-lg font-bold text-gray-800 leading-tight">{{ $document->title }}</p>
                    </div>

                    <div class="h-px bg-gray-200/50 w-full"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-1">Penandatangan</span>
                            <p class="text-gray-800 font-bold">{{ $document->official->name }}</p>
                            <p class="text-xs text-gray-500">{{ $document->official->position }}</p>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-gray-400 mb-1">Waktu Verifikasi</span>
                            <p class="text-gray-800 font-bold">
                                {{ $document->updated_at->translatedFormat('d M Y') }}
                            </p>
                            <p class="text-xs text-gray-500">Pukul {{ $document->updated_at->format('H:i') }} WIB</p>
                        </div>
                    </div>
                </div>

                @if($isValid)
                    <div class="space-y-4">
                        <a href="{{ Storage::url($document->signed_file_path) }}" target="_blank" class="btn-primary w-full flex items-center justify-center gap-3 text-white py-4 rounded-2xl font-extrabold text-sm tracking-widest uppercase transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Buka Dokumen Asli
                        </a>
                        <p class="text-center text-[10px] text-gray-400 px-6">
                            *Dokumen ini dilindungi secara kriptografis oleh Yota Adiwidya Center. Modifikasi ilegal akan membatalkan status verifikasi ini.
                        </p>
                    </div>
                @else
                    <div class="p-4 bg-red-50 border border-red-100 rounded-2xl">
                        <p class="text-red-600 text-xs leading-relaxed text-center font-medium">
                            Perhatian: Link verifikasi ini merujuk pada dokumen yang datanya tidak cocok dengan sertifikat asli. Harap segera hubungi pihak penerbit.
                        </p>
                    </div>
                @endif
            </div>
        </div>


    </div>
</x-guest-layout>
