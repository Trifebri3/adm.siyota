<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tautan Undangan Tidak Berlaku | YOTA Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-6">

<div class="max-w-md w-full bg-slate-900 border border-red-500/30 rounded-3xl p-8 text-center shadow-2xl space-y-5">
    <div class="w-16 h-16 mx-auto rounded-2xl bg-red-500/15 border border-red-500/30 flex items-center justify-center text-red-400 text-2xl font-black">
        ✕
    </div>
    <h1 class="text-xl font-black text-white">Tautan Undangan Tidak Berlaku</h1>
    <p class="text-xs text-slate-300 leading-relaxed">{{ $reason }}</p>
    <div class="pt-2">
        <a href="{{ route('login') }}" class="inline-block px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold uppercase tracking-wider">
            Kembali ke Halaman Login
        </a>
    </div>
</div>

</body>
</html>
