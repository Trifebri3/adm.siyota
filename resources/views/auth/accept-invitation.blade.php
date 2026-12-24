<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun Undangan | YOTA Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-6">

<div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
    <div class="text-center border-b border-slate-800 pb-5">
        <span class="inline-block px-3 py-1 rounded-full bg-lime-400/15 text-lime-300 text-[10px] font-black uppercase tracking-widest mb-3">
            Tautan 1 Kali Klik Terverifikasi
        </span>
        <h1 class="text-2xl font-black text-white">Aktivasi Akun YOTA</h1>
        <p class="text-xs text-slate-400 mt-1">Buat password untuk mulai mengakses sistem surat &amp; E-TTD.</p>
    </div>

    <div class="bg-slate-950 rounded-2xl p-4 border border-slate-800 space-y-2 text-xs">
        <div class="flex justify-between">
            <span class="text-slate-400">Nama</span>
            <span class="font-bold text-white">{{ $invitation->name }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-400">Email</span>
            <span class="font-mono text-slate-200">{{ $invitation->email }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-400">Jabatan</span>
            <span class="font-bold text-lime-300">{{ $invitation->position }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-400">Role</span>
            <span class="uppercase font-bold text-emerald-400">{{ $invitation->role }}</span>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-red-950/60 border border-red-500/40 rounded-xl p-3 text-xs text-red-300">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('invitation.accept', $token) }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Password Baru (Min. 8 Karakter)</label>
            <input type="password" name="password" required minlength="8" autocomplete="new-password"
                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:border-lime-400 focus:outline-none">
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Konfirmasi Password</label>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:border-lime-400 focus:outline-none">
        </div>

        <button type="submit" class="w-full py-3.5 rounded-xl bg-lime-400 hover:bg-lime-300 text-slate-950 font-black text-xs uppercase tracking-widest transition">
            Aktifkan Akun &amp; Masuk
        </button>
    </form>
</div>

</body>
</html>
