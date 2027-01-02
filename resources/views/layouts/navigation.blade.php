<nav x-data="{ open: false }" class="w-full">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
                        <img src="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}" class="block h-9 w-auto transition group-hover:scale-105" alt="Logo Yota" />
                        <div class="hidden lg:block leading-tight">
                            <span class="block font-extrabold text-xs tracking-tight text-slate-900">YOTA CENTER</span>
                            <span class="block text-[9px] font-bold uppercase tracking-widest text-emerald-600">E-TTD Kriptografi</span>
                        </div>
                    </a>
                </div>

                <div class="hidden md:flex md:items-center md:ms-8 gap-1">
                    @php
                        $navBase = 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all';
                        $navActive = 'bg-slate-900 text-lime-300 shadow-sm';
                        $navIdle = 'text-slate-600 hover:text-slate-900 hover:bg-slate-100';
                    @endphp

                    <a href="{{ route('dashboard') }}" class="{{ $navBase }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>

                    @can('access-signature')
                        <a href="{{ route('letters.create') }}" class="{{ $navBase }} {{ request()->routeIs('letters.*') ? $navActive : $navIdle }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Buat Surat</span>
                        </a>

                        <a href="{{ route('documents.create') }}" class="{{ $navBase }} {{ request()->routeIs('documents.create') ? $navActive : $navIdle }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Upload PDF</span>
                        </a>
                    @endcan

                    <a href="{{ route('admin.arsip') }}" class="{{ $navBase }} {{ request()->routeIs('admin.arsip') || request()->routeIs('documents.double-check') ? $navActive : $navIdle }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        <span>Arsip Surat</span>
                    </a>

                    <a href="{{ route('attachments.index') }}" class="{{ $navBase }} {{ request()->routeIs('attachments.*') ? $navActive : $navIdle }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <span>Lampiran</span>
                    </a>

                    <a href="{{ route('qr-signatures.index') }}" class="{{ $navBase }} {{ request()->routeIs('qr-signatures.*') ? $navActive : $navIdle }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        <span>TTD QR Stiker</span>
                    </a>

                    @can('manage-users')
                        <a href="{{ route('admin.users.index') }}" class="{{ $navBase }} {{ request()->routeIs('admin.users.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 bg-emerald-50/70 hover:bg-emerald-100' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Panel Admin</span>
                        </a>
                    @endcan

                    <a href="{{ config('yota.access_url', 'https://access.siyota.or.id') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-[#144D29] bg-[#E8F3EB] hover:bg-[#144D29] hover:text-white transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Kembali ke Access</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-red-600 bg-red-50 hover:bg-red-600 hover:text-white transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Right User Menu --}}
            <div class="hidden md:flex md:items-center md:ms-6 gap-3">
                @if(Auth::user()->position)
                    <span class="hidden xl:inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-extrabold uppercase tracking-wider">
                        {{ Auth::user()->position }}
                    </span>
                @endif

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3 py-1.5 border border-slate-200/80 text-xs font-bold rounded-xl text-slate-700 bg-white hover:bg-slate-50 focus:outline-none transition shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="fill-current h-3.5 w-3.5 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2.5 border-b border-slate-100">
                            <div class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()->name }}</div>
                            <div class="text-[10px] text-slate-500 truncate">{{ Auth::user()->position ?: strtoupper(Auth::user()->role ?? 'USER') }}</div>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Pengaturan Profil') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('verify.offline')">
                            {{ __('Verifikasi QR Abadi') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="block w-full px-4 py-2 text-start text-sm leading-5 text-red-600 font-semibold hover:bg-red-50 focus:outline-none transition duration-150 ease-in-out">
                                {{ __('Keluar') }}
                            </button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Mobile Hamburger --}}
            <div class="-me-2 flex items-center md:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Menu --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden md:hidden bg-white border-t border-slate-100 shadow-lg">
        <div class="px-4 py-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>

            @can('access-signature')
                <x-responsive-nav-link :href="route('letters.create')" :active="request()->routeIs('letters.*')">
                    Buat Surat Otomatis
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('documents.create')" :active="request()->routeIs('documents.create')">
                    Upload PDF
                </x-responsive-nav-link>
            @endcan

            <x-responsive-nav-link :href="route('admin.arsip')" :active="request()->routeIs('admin.arsip')">
                Arsip Surat
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('attachments.index')" :active="request()->routeIs('attachments.*')">
                Lampiran Surat (PDF)
            </x-responsive-nav-link>

            @can('manage-users')
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" class="text-emerald-700 font-bold">
                    Panel Admin (User &amp; Invite)
                </x-responsive-nav-link>
            @endcan

            <a href="{{ config('yota.access_url', 'https://access.siyota.or.id') }}" target="_blank" rel="noopener noreferrer"
               class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-bold text-[#144D29] hover:bg-emerald-50 transition">
                Portal SIYOTA Access
            </a>
        </div>

        <div class="pt-3 pb-3 border-t border-slate-100 px-4">
            <div class="text-sm font-bold text-slate-900">{{ Auth::user()->name }}</div>
            <div class="text-xs text-slate-500">{{ Auth::user()->position ?: Auth::user()->email }}</div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">Pengaturan Profil</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-red-600 hover:bg-red-50 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
