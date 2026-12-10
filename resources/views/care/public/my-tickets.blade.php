<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiket Layanan Saya - CARE IHI</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('care.public.index') }}" class="text-sm font-black text-emerald-700">CARE IHI &bull; Tiket Saya</a>
            <div class="flex items-center gap-3 text-xs">
                <span class="font-bold text-slate-600">{{ $user->name }}</span>
                <a href="{{ route('care.public.index') }}" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold">+ Ajukan Layanan</a>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 font-bold cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-8 space-y-6">
        @if(session('error'))
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
            <h1 class="text-lg font-black text-slate-900">Riwayat Permintaan Layanan &amp; Pengaduan Saya</h1>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                            <th class="py-2.5 pr-3">No. Tiket</th>
                            <th class="py-2.5 px-3">Subjek &amp; Platform</th>
                            <th class="py-2.5 px-3">Kategori</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 pl-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tickets as $t)
                            <tr>
                                <td class="py-3 pr-3 font-black text-emerald-700">{{ $t->ticket_number }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $t->subject }}</div>
                                    <div class="text-[11px] text-slate-400 uppercase">{{ $t->source_platform }}</div>
                                </td>
                                <td class="py-3 px-3">{{ $t->category?->name ?? '-' }}</td>
                                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $t->status) }}</span></td>
                                <td class="py-3 pl-3"><a href="{{ route('care.public.track', ['ticket_number' => $t->ticket_number]) }}" class="text-emerald-700 font-bold hover:underline">Lihat Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada tiket atas email {{ $user->email }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $tickets->links() }}</div>
        </div>
    </main>
</body>
</html>
