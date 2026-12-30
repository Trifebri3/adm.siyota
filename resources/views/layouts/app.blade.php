<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Yota Adiwidya Center — Sistem Surat &amp; E-TTD Kriptografi</title>

        <link rel="icon" type="image/png" href="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <style>
            body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
            .nav-glass { background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(14px); }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased text-slate-900 bg-slate-50 selection:bg-lime-200 selection:text-slate-900">

        <div class="min-h-screen flex flex-col">

            {{-- Service Identity Strip (Pembeda Jelas Antar Layanan SIYOTA) --}}
            <div class="bg-slate-950 text-white px-4 py-1.5 text-[11px]">
                <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-black tracking-wider text-[10px]">SIYOTA ADM</span>
                        <span class="text-slate-300 font-medium">Sistem Persuratan Resmi &amp; E-TTD Kriptografi Ed25519</span>
                    </div>
                    <span class="hidden sm:inline font-mono text-amber-300 text-[10px]">adm.siyota.or.id</span>
                </div>
            </div>

            {{-- Sticky Top Navigation --}}
            <div class="sticky top-0 z-50 nav-glass border-b border-slate-200/70">
                @include('layouts.navigation')
            </div>

            {{-- Optional Page Header --}}
            @isset($header)
                <header class="bg-white border-b border-slate-200/60">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- Main Content --}}
            <main class="flex-grow">
                {{ $slot }}
            </main>

            {{-- Compact Executive Footer --}}
            <footer class="bg-slate-950 text-slate-400 border-t border-slate-800/80 mt-16">
                <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}" alt="Logo Yota" class="h-8 w-auto opacity-90">
                        <div>
                            <div class="text-xs font-extrabold text-white tracking-wide">YOTA ADIWIDYA CENTER</div>
                            <div class="text-[10px] text-slate-500">Yayasan Yota Wujudkan Asa • Ed25519 Cryptographic Vault</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 text-[11px]">
                        <a href="{{ route('verify.offline') }}" class="text-slate-400 hover:text-lime-400 font-semibold transition">Verifikasi QR Abadi</a>
                        <span class="text-slate-700">•</span>
                        <span class="inline-flex items-center gap-1.5 text-emerald-400 font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Ed25519 Secured
                        </span>
                    </div>
                </div>
            </footer>
        </div>

    </body>
</html>
