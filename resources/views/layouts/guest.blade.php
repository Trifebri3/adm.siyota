<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Login | Yota Adiwidya Center — E-TTD Kriptografi</title>

        <link rel="icon" type="image/png" href="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <style>
            body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
            .vault-grid {
                background-image:
                    linear-gradient(to right, rgba(255,255,255,0.035) 1px, transparent 1px),
                    linear-gradient(to bottom, rgba(255,255,255,0.035) 1px, transparent 1px);
                background-size: 28px 28px;
            }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased bg-slate-100 text-slate-900 selection:bg-lime-200 selection:text-slate-900">
        <div class="min-h-screen flex items-center justify-center p-4 sm:p-8 bg-[radial-gradient(ellipse_at_top_right,_rgba(190,242,100,0.22),_transparent_50%),radial-gradient(ellipse_at_bottom_left,_rgba(16,185,129,0.14),_transparent_50%)]">

            <div class="w-full max-w-5xl bg-white rounded-[2rem] shadow-[0_30px_80px_-20px_rgba(15,23,42,0.18)] border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

                {{-- LEFT PANEL: BRAND & SECURITY SHOWCASE --}}
                <div class="lg:col-span-6 relative bg-slate-950 text-white p-8 sm:p-11 flex flex-col justify-between overflow-hidden vault-grid">
                    <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-lime-400/20 blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/20 blur-3xl pointer-events-none"></div>

                    <div class="relative z-10">
                        <a href="/" class="inline-flex items-center gap-3 group">
                            <div class="bg-white p-2 rounded-2xl shadow-lg transition group-hover:scale-105">
                                <img src="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}" alt="Logo Yota" class="h-10 w-auto">
                            </div>
                            <div>
                                <div class="text-sm font-extrabold tracking-wide text-white">YOTA ADIWIDYA CENTER</div>
                                <div class="text-[10px] font-bold uppercase tracking-[0.2em] text-lime-400">Yayasan Yota Wujudkan Asa</div>
                            </div>
                        </a>

                        <div class="mt-10">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/10 text-lime-300 text-[10px] font-extrabold uppercase tracking-widest">
                                <span class="w-1.5 h-1.5 rounded-full bg-lime-400 animate-pulse"></span>
                                Cryptographic Document Vault
                            </span>
                            <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight text-white">
                                Sistem Persuratan &amp; <span class="text-lime-400">E-TTD Kriptografi</span>
                            </h1>
                            <p class="mt-3 text-xs sm:text-sm text-slate-400 leading-relaxed">
                                Platform resmi pembuatan surat, tanda tangan digital berlapis, dan verifikasi keaslian dokumen berstandar kriptografi modern.
                            </p>
                        </div>

                        <div class="mt-8 space-y-3">
                            <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-white/[0.04] border border-white/[0.07]">
                                <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-white">Ed25519 Page-Lock Chain</div>
                                    <div class="text-[11px] text-slate-400">Setiap halaman terkunci rantai hash kriptografi anti-manipulasi.</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-white/[0.04] border border-white/[0.07]">
                                <div class="w-8 h-8 rounded-xl bg-lime-400/20 text-lime-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-white">QR Abadi &amp; Terverifikasi Offline</div>
                                    <div class="text-[11px] text-slate-400">Sertifikat digital tertanam langsung di QR, tetap sah selamanya.</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-white/[0.04] border border-white/[0.07]">
                                <div class="w-8 h-8 rounded-xl bg-sky-500/20 text-sky-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-white">30 Template Resmi &amp; Multi-TTD</div>
                                    <div class="text-[11px] text-slate-400">Buat surat otomatis, kompresi PDF wajib, dan TTD kolaboratif.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-10 mt-8 pt-6 border-t border-white/10 flex items-center justify-between gap-3">
                        <span class="text-[10px] text-slate-500 font-semibold uppercase tracking-widest">&copy; {{ date('Y') }} YOTA Center</span>
                        <a href="{{ route('verify.offline') }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-lime-300 hover:text-lime-200 transition">
                            <span>Verifikasi QR Abadi</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </div>

                {{-- RIGHT PANEL: FORM LOGIN --}}
                <div class="lg:col-span-6 p-8 sm:p-12 flex flex-col justify-center bg-white">
                    <div class="max-w-sm w-full mx-auto">
                        <div class="mb-8">
                            <span class="text-[10px] font-black uppercase tracking-[0.22em] text-emerald-600">OTENTIKASI PORTAL</span>
                            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Selamat Datang Kembali</h2>
                            <p class="text-xs text-slate-500 mt-1.5">Masuk menggunakan akun resmi yang telah diaktifkan oleh Administrator.</p>
                        </div>

                        {{ $slot }}

                        <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                            <p class="text-[11px] text-slate-400">
                                Belum memiliki akses? Hubungi <strong class="text-slate-600">Administrator YOTA</strong> untuk menerima tautan undangan email 1x klik.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </body>
</html>
