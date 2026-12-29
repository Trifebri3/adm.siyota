<x-app-layout>
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">ADMINISTRASI &amp; KONTROL AKSES</span>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight mt-1">Panel Manajemen Pengguna &amp; Persuratan</h1>
                    <p class="text-xs text-slate-500 mt-1">Kelola undangan akun satu kali klik, penetapan jabatan, status keaktifan pengguna, penomoran surat keluar, serta ekspor rekapan CSV.</p>
                </div>
            </div>

            {{-- Flash Alerts --}}
            @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('warning'))
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Tautan Undangan 1x Klik yang Baru Dibuat --}}
            @if(session('last_invite_url'))
                <div class="p-5 rounded-2xl bg-slate-900 text-slate-100 border border-lime-400/40 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-black uppercase tracking-widest text-lime-400">
                            Tautan Undangan 1x Klik untuk {{ session('last_invite_email') }}
                        </span>
                        <button type="button" onclick="copyInviteLink()" class="px-3 py-1 rounded-lg bg-lime-400 text-slate-950 text-[10px] font-black uppercase">
                            Salin Link
                        </button>
                    </div>
                    <input id="lastInviteUrlInput" type="text" readonly value="{{ session('last_invite_url') }}"
                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono text-lime-200">
                    <p class="text-[10px] text-slate-400">Hati-hati: jangan diklik sendiri oleh admin karena tautan ini hanya berlaku <strong>1 kali klik</strong>.</p>
                </div>
            @endif

            {{-- Stats Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total Akun</span>
                    <p class="text-3xl font-black text-slate-900 mt-1">{{ $users->count() }}</p>
                </div>
                <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-emerald-500">
                    <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Akun Aktif</span>
                    <p class="text-3xl font-black text-slate-900 mt-1">{{ $users->where('is_active', true)->count() }}</p>
                </div>
                <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-red-500">
                    <span class="text-[10px] font-black uppercase tracking-widest text-red-500">Dinonaktifkan</span>
                    <p class="text-3xl font-black text-slate-900 mt-1">{{ $users->where('is_active', false)->count() }}</p>
                </div>
                <div class="bg-white p-6 rounded-3xl border border-slate-200/70 shadow-sm border-l-4 border-l-amber-400">
                    <span class="text-[10px] font-black uppercase tracking-widest text-amber-500">Undangan Pending</span>
                    <p class="text-3xl font-black text-slate-900 mt-1">{{ $invitations->filter(fn($i) => !$i->isUsed() && !$i->isRevoked() && !$i->isExpired())->count() }}</p>
                </div>
            </div>

            {{-- Pengaturan Nomor Surat Keluar & Export CSV Rekapan --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Set Nomor Awal Surat Keluar --}}
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="bg-slate-900 px-6 py-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-black text-white">Pengaturan Penomoran Surat Keluar</h2>
                            <p class="text-[11px] text-slate-400">Tetapkan nomor urut awal surat yang akan dilanjutkan secara otomatis</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-lime-400/15 text-lime-300 text-[10px] font-mono font-black">
                            Berikutnya: {{ $formattedNextSeq }}
                        </span>
                    </div>
                    <form action="{{ route('admin.users.letter-numbering') }}" method="POST" class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Nomor Berikutnya</label>
                            <input type="number" name="next_number" min="1" max="999999" required
                                   value="{{ old('next_number', $nextLetterNumber) }}"
                                   class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-mono font-black text-slate-900 focus:border-lime-500 focus:ring-lime-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Digit Padding</label>
                            <select name="padding" class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-bold">
                                <option value="3" {{ (int) $letterPadding === 3 ? 'selected' : '' }}>3 Digit (001)</option>
                                <option value="4" {{ (int) $letterPadding === 4 ? 'selected' : '' }}>4 Digit (0001)</option>
                                <option value="5" {{ (int) $letterPadding === 5 ? 'selected' : '' }}>5 Digit (00001)</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-lime-400 text-white hover:text-slate-950 font-black text-xs uppercase tracking-wider transition">
                                Simpan Nomor
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Export CSV Rekapan Surat Keluar --}}
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="bg-emerald-900 px-6 py-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-black text-white">Export CSV Rekapan Surat Keluar</h2>
                            <p class="text-[11px] text-emerald-200/80">Format CSV UTF-8 rapi langsung dibuka di Microsoft Excel</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-white/15 text-white text-[10px] font-black uppercase">Excel Ready</span>
                    </div>
                    <form action="{{ route('letters.export-csv') }}" method="GET" class="p-6 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Dari Tanggal</label>
                            <input type="date" name="from_date" class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Sampai</label>
                            <input type="date" name="to_date" class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Status</label>
                            <select name="status" class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="signed">Tersegel (T1)</option>
                                <option value="ultra_secret">Ultra Secret (T2)</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs uppercase tracking-wider transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export CSV</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Form Undang User Baru via Email (1x Klik) --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="bg-slate-900 px-8 py-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-black text-white">Undang Pengguna Baru melalui Email</h2>
                        <p class="text-[11px] text-slate-400">Tautan aktivasi dikirim langsung ke email penerima, berlaku satu kali klik, dengan ruang kerja terisolasi.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-lime-400/15 text-lime-300 text-[10px] font-black uppercase tracking-wider">Tautan Satu Kali Klik</span>
                </div>

                <form action="{{ route('admin.users.invite') }}" method="POST" class="p-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama lengkap penerima"
                               class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold focus:border-lime-500 focus:ring-lime-500">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Email Tujuan</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@siyota.or.id"
                               class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold focus:border-lime-500 focus:ring-lime-500">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Jabatan</label>
                        <select name="position" id="positionSelect" required onchange="toggleCustomPosition(this.value)"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold focus:border-lime-500 focus:ring-lime-500">
                            @foreach($presetPositions as $pos)
                                <option value="{{ $pos }}" {{ old('position') === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                            @endforeach
                            <option value="__custom__" {{ old('position') === '__custom__' ? 'selected' : '' }}>+ Jabatan Lainnya (Custom)</option>
                        </select>
                        <input type="text" name="custom_position" id="customPositionInput" value="{{ old('custom_position') }}"
                               placeholder="Tulis jabatan custom..."
                               class="mt-2 w-full rounded-xl border-slate-200 bg-white text-xs font-semibold hidden">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Role Sistem</label>
                        <select name="role" required class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold focus:border-lime-500 focus:ring-lime-500">
                            @foreach($availableRoles as $val => $label)
                                <option value="{{ $val }}" {{ old('role', 'otoritas') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Masa Aktif &amp; Mode Tautan</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select name="duration_minutes" id="durationSelect" onchange="toggleCustomMinutes(this.value)"
                                    class="rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-lime-500 focus:ring-lime-500">
                                <option value="15">15 Menit</option>
                                <option value="30">30 Menit</option>
                                <option value="60" selected>60 Menit</option>
                                <option value="180">3 Jam</option>
                                <option value="1440">24 Jam</option>
                                <option value="2880">48 Jam</option>
                                <option value="">Custom Menit</option>
                            </select>
                            <select name="access_mode" class="rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-lime-500 focus:ring-lime-500">
                                <option value="single_click">1x Klik</option>
                                <option value="duration_only">Durasi Saja</option>
                            </select>
                        </div>
                        <input type="number" name="custom_minutes" id="customMinutesInput" min="1" max="10080"
                               placeholder="Durasi dalam menit (cth: 10)"
                               class="mt-2 w-full rounded-xl border-slate-200 bg-white text-xs font-semibold hidden">
                    </div>

                    <div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-3 px-4 rounded-xl bg-slate-900 hover:bg-lime-400 text-white hover:text-slate-950 font-black text-xs uppercase tracking-widest transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Kirim Undangan</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Daftar Akun Pengguna --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-8 py-5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-900">Daftar Akun Pengguna</h2>
                    <span class="text-[11px] text-slate-400 font-semibold">Nonaktifkan akun untuk langsung memblokir akses login &amp; sesi aktif</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <tr>
                                <th class="px-6 py-4">Pengguna</th>
                                <th class="px-6 py-4">Jabatan &amp; Role</th>
                                <th class="px-6 py-4">Dokumen</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Aksi Admin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach($users as $u)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $u->email }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <form action="{{ route('admin.users.update-role', $u->id) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="position" value="{{ $u->position ?? 'Pejabat / Staff' }}" required
                                                   class="rounded-lg border-slate-200 text-xs font-semibold px-2.5 py-1.5 w-40">
                                            <select name="role" class="rounded-lg border-slate-200 text-xs font-semibold px-2 py-1.5">
                                                @foreach(array_keys($availableRoles) as $rk)
                                                    <option value="{{ $rk }}" {{ $u->role === $rk ? 'selected' : '' }}>{{ strtoupper($rk) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-900 hover:text-white text-[10px] font-black uppercase transition">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">{{ $u->documents_count }} surat</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($u->isActive())
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> AKTIF
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-100 text-red-700 text-[10px] font-black uppercase">
                                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> NONAKTIF
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if($u->id !== auth()->id())
                                            <form action="{{ route('admin.users.toggle-status', $u->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                @if($u->isActive())
                                                    <button type="submit" onclick="return confirm('Matikan akun {{ $u->name }}? User tidak akan bisa login lagi.')"
                                                            class="px-3.5 py-2 rounded-xl bg-red-50 hover:bg-red-600 text-red-600 hover:text-white text-[10px] font-black uppercase tracking-wider transition">
                                                        Matikan Akun
                                                    </button>
                                                @else
                                                    <button type="submit"
                                                            class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white text-[10px] font-black uppercase tracking-wider transition">
                                                        Aktifkan Akun
                                                    </button>
                                                @endif
                                            </form>
                                        @else
                                            <span class="text-[10px] font-bold text-slate-400 uppercase">Akun Anda</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Riwayat Undangan Email (1x Klik) --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-8 py-5 border-b border-slate-100">
                    <h2 class="text-base font-black text-slate-900">Riwayat Undangan Email (1 Kali Klik)</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <tr>
                                <th class="px-6 py-4">Penerima</th>
                                <th class="px-6 py-4">Jabatan / Role</th>
                                <th class="px-6 py-4">Status 1x Klik</th>
                                <th class="px-6 py-4">Kedaluwarsa</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($invitations as $inv)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900">{{ $inv->name }}</div>
                                        <div class="text-slate-500 font-mono">{{ $inv->email }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-bold text-slate-800">{{ $inv->position }}</span>
                                        <span class="ml-1 px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold uppercase text-slate-600">{{ $inv->role }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($inv->isUsed())
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-black text-[10px] uppercase">{{ $inv->status_label }}</span>
                                        @elseif($inv->isRevoked() || $inv->isExpired())
                                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 font-black text-[10px] uppercase">{{ $inv->status_label }}</span>
                                        @elseif($inv->isClicked())
                                            <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-700 font-black text-[10px] uppercase">{{ $inv->status_label }}</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 font-black text-[10px] uppercase">{{ $inv->status_label }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">
                                        <div>{{ $inv->expires_at->format('d/m/Y H:i') }}</div>
                                        <div class="text-[10px] text-slate-400 font-semibold">{{ $inv->duration_label }} • {{ $inv->single_click ? '1x Klik' : 'Durasi Saja' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        @if(!$inv->isUsed())
                                            <form action="{{ route('admin.users.invitations.resend', $inv->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-lime-400 text-white hover:text-slate-950 font-black text-[10px] uppercase transition">
                                                    Kirim Ulang
                                                </button>
                                            </form>
                                            @if(!$inv->isRevoked())
                                                <form action="{{ route('admin.users.invitations.revoke', $inv->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-black text-[10px] uppercase transition">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-slate-400 font-bold">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-400">Belum ada riwayat undangan email.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        function toggleCustomPosition(val) {
            const input = document.getElementById('customPositionInput');
            if (val === '__custom__') {
                input.classList.remove('hidden');
                input.required = true;
            } else {
                input.classList.add('hidden');
                input.required = false;
            }
        }
        toggleCustomPosition(document.getElementById('positionSelect').value);

        function toggleCustomMinutes(val) {
            const input = document.getElementById('customMinutesInput');
            if (val === '') {
                input.classList.remove('hidden');
                input.required = true;
            } else {
                input.classList.add('hidden');
                input.required = false;
                input.value = '';
            }
        }

        function copyInviteLink() {
            const el = document.getElementById('lastInviteUrlInput');
            if (!el) return;
            el.select();
            navigator.clipboard?.writeText(el.value);
            alert('Tautan undangan 1x klik berhasil disalin!');
        }
    </script>
</x-app-layout>
