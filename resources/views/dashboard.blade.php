<x-app-layout>
    @php
        $user = Auth::user();
        $docs = \App\Models\Document::visibleTo($user)->with(['official', 'collaborators'])->latest()->get();
        $totalDocs = $docs->count();
        $signedDocs = $docs->whereIn('status', ['signed', 'ultra_secret'])->count();
        $ultraDocs = $docs->where('status', 'ultra_secret')->count();
        $pendingDocs = $docs->where('status', 'pending')->count();
        $coSignPending = $docs->filter(fn($d) => !$d->isOwnedByOrAdmin($user) && $d->collaborators->where('user_id', $user->id)->where('status', 'pending')->isNotEmpty())->count();
    @endphp

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Hero Welcome Banner --}}
        <div class="relative overflow-hidden rounded-3xl bg-slate-900 text-white p-8 shadow-xl">
            <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-lime-400/15 blur-3xl pointer-events-none"></div>
            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-lime-300 text-[10px] font-black uppercase tracking-widest mb-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-lime-400"></span>
                        {{ $user->position ?: strtoupper($user->role ?? 'PENGGUNA') }} • {{ $user->isAdmin() ? 'Hak Akses Administrator' : 'Ruang Kerja Terisolasi' }}
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Selamat Datang, {{ $user->name }}</h1>
                    <p class="text-slate-400 text-xs sm:text-sm mt-1.5 max-w-xl leading-relaxed">
                        Kelola penyusunan surat resmi, penandatanganan elektronik berlapis (Ed25519), serta pengamanan arsip dokumen lembaga dalam satu ekosistem terpadu.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <a href="{{ config('yota.access_url', 'https://access.siyota.or.id') }}"
                       class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-white/10 hover:bg-white/20 text-lime-300 border border-lime-400/30 font-bold text-xs uppercase tracking-wider transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Kembali ke Access</span>
                    </a>
                    <a href="{{ route('letters.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-lime-400 hover:bg-lime-300 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Buat Surat Otomatis</span>
                    </a>
                    <a href="{{ route('documents.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white/10 hover:bg-white/20 text-white border border-white/15 font-bold text-xs uppercase tracking-wider transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Upload PDF</span>
                    </a>
                    <a href="{{ route('attachments.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white/10 hover:bg-white/20 text-white border border-white/15 font-bold text-xs uppercase tracking-wider transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <span>Lampiran</span>
                    </a>
                    @can('manage-users')
                        <a href="{{ route('admin.users.index') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-400/30 font-bold text-xs uppercase tracking-wider transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Panel Admin</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm">
                <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total Dokumen</span>
                <p class="text-3xl font-black text-slate-900 mt-1">{{ $totalDocs }}</p>
                <p class="text-[11px] text-slate-400 mt-1">{{ $user->isAdmin() ? 'Seluruh dokumen lembaga' : 'Dokumen pribadi & kolaborasi' }}</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-emerald-500">
                <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Dokumen Tersegel</span>
                <p class="text-3xl font-black text-slate-900 mt-1">{{ $signedDocs }}</p>
                <p class="text-[11px] text-slate-400 mt-1">{{ $ultraDocs }} dokumen tingkat Ultra Secret</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-amber-400">
                <span class="text-[10px] font-black uppercase tracking-widest text-amber-600">Menunggu Pengesahan</span>
                <p class="text-3xl font-black text-slate-900 mt-1">{{ $pendingDocs }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Siap dibubuhkan tanda tangan</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-sky-500">
                <span class="text-[10px] font-black uppercase tracking-widest text-sky-600">Permintaan TTD Bersama</span>
                <p class="text-3xl font-black text-slate-900 mt-1">{{ $coSignPending }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Menunggu tanda tangan Anda</p>
            </div>
        </div>

        {{-- Recent Documents --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="font-black text-slate-900 text-base">Aktivitas Dokumen Terbaru</h2>
                    <p class="text-[11px] text-slate-400">5 surat terakhir yang dapat Anda akses</p>
                </div>
                <a href="{{ route('admin.arsip') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-900 text-slate-700 hover:text-white text-xs font-bold transition">
                    Lihat Semua Arsip →
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($docs->take(5) as $doc)
                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/80 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ $doc->title }}</p>
                                @if(!$doc->isOwnedByOrAdmin($user))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[9px] font-black uppercase">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        TTD Bersama
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $doc->doc_type }} • {{ $doc->total_pages ?? 1 }} Hal • {{ $doc->created_at->diffForHumans() }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($doc->status === 'ultra_secret')
                                <span class="px-3 py-1 rounded-full bg-slate-900 text-lime-400 text-[10px] font-black uppercase">Ultra Secret</span>
                            @elseif($doc->status === 'signed')
                                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase">Tersegel</span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black uppercase">Pending</span>
                            @endif

                            <a href="{{ route('pdf.editor', $doc->id) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-900 text-slate-700 hover:text-white text-[10px] font-black uppercase transition">
                                Buka Editor
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center space-y-3">
                        <p class="text-sm font-bold text-slate-500">Belum ada dokumen di ruang kerja Anda.</p>
                        <div class="flex justify-center gap-2">
                            <a href="{{ route('letters.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-lime-400 text-slate-950 text-xs font-black">Buat Surat Otomatis</a>
                            <a href="{{ route('documents.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Upload PDF</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</x-app-layout>
