<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Petugas — CARE Melayani Institut Hijau Indonesia</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/webp" href="/logo-care.webp">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#059669">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl p-8 shadow-2xl space-y-5">
        <div>
            <div class="flex items-center gap-3 mb-3">
                <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-9 w-auto object-contain">
                <span class="h-6 w-px bg-slate-200"></span>
                <img src="/logo-care.webp" alt="CARE Melayani" class="h-9 w-9 object-contain">
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-extrabold uppercase">CARE Melayani</span>
            </div>
            <h1 class="text-xl font-black text-slate-900">Masuk ke Meja Layanan</h1>
            <p class="text-xs text-slate-500">Satu dashboard terpusat untuk mengelola tiket E-Learning, Program, Forum, dan Publik.</p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('care.admin.login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email Petugas</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                <input type="password" name="password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Masuk Dashboard CARE</button>
        </form>

        <div class="relative flex py-1 items-center">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="flex-shrink mx-3 text-[10px] font-bold text-slate-400 uppercase">Atau</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <a href="{{ route('sso.login') }}" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 text-xs font-extrabold transition">
            Masuk dengan Akun IHI (SSO Portal)
        </a>

        <div class="text-center">
            <a href="{{ route('care.public.index') }}" class="text-xs font-bold text-slate-400 hover:text-slate-700">&larr; Kembali ke Portal Publik</a>
        </div>
    </div>
</body>
</html>
