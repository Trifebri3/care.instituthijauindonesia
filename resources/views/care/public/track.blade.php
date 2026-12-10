<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak Tiket — CARE Melayani Institut Hijau Indonesia</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/webp" href="/logo-care.webp">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#059669">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('care.public.index') }}" class="flex items-center gap-2.5 text-sm font-black text-emerald-700">
                <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 w-auto object-contain">
                <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 object-contain">
                <span>&larr; CARE Melayani</span>
            </a>
            <form action="{{ route('care.public.track') }}" method="GET" class="flex gap-2">
                <input type="text" name="ticket_number" value="{{ $ticketNumber }}" placeholder="CARE-2026-0001" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold" required>
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">Cari</button>
            </form>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8 space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
        @endif

        @if(!$ticket)
            <div class="bg-white rounded-3xl border border-slate-200 p-8 text-center space-y-2">
                <h1 class="text-lg font-black text-slate-900">Lacak Status Tiket CARE</h1>
                <p class="text-xs text-slate-500">{{ $ticketNumber !== '' ? 'Tiket "' . $ticketNumber . '" tidak ditemukan.' : 'Masukkan nomor tiket CARE Anda pada kolom pencarian di atas.' }}</p>
            </div>
        @else
            <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 text-[11px] font-black border border-emerald-200">{{ $ticket->ticket_number }}</span>
                        <h1 class="text-xl font-black text-slate-900 mt-1.5">{{ $ticket->subject }}</h1>
                        <div class="text-xs text-slate-500 mt-0.5">Kategori: <strong>{{ $ticket->category?->name ?? '-' }}</strong> &bull; Unit: <strong>{{ $ticket->department?->name ?? '-' }}</strong></div>
                    </div>
                    <div class="text-right">
                        <span class="px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-extrabold uppercase">{{ str_replace('_', ' ', $ticket->status) }}</span>
                        <div class="text-[11px] text-slate-400 mt-1">Target SLA: {{ optional($ticket->sla_due_at)->format('d M Y H:i') }}</div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h2 class="text-xs font-black uppercase text-slate-400">Riwayat Percakapan</h2>
                    @foreach($ticket->messages as $msg)
                        <div class="p-3.5 rounded-2xl border {{ $msg->sender_type === 'agent' ? 'bg-emerald-50/50 border-emerald-200 ml-6' : 'bg-slate-50 border-slate-200 mr-6' }}">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 mb-1">
                                <span>{{ $msg->sender_name }} ({{ strtoupper($msg->channel) }})</span>
                                <span>{{ $msg->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <p class="text-xs text-slate-800 whitespace-pre-line">{{ $msg->body }}</p>
                        </div>
                    @endforeach
                </div>

                @if($ticket->status === 'resolved' && !$ticket->feedback)
                    <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3">
                        <h3 class="text-sm font-black text-emerald-900">Konfirmasi Penyelesaian</h3>
                        <p class="text-xs text-emerald-800">Petugas telah menandai kasus ini selesai (Resolved). Apakah kendala Anda sudah teratasi?</p>
                        <form action="{{ route('care.public.feedback', $ticket->ticket_number) }}" method="POST" class="space-y-3">
                            @csrf
                            <div class="flex flex-wrap gap-3 text-xs font-bold">
                                <label class="inline-flex items-center gap-1.5"><input type="radio" name="confirmed_resolved" value="1" checked> Ya, Sudah Selesai (Tutup Tiket)</label>
                                <label class="inline-flex items-center gap-1.5"><input type="radio" name="confirmed_resolved" value="0"> Belum, Buka Kembali (Reopen)</label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <select name="rating" class="px-3 py-2 rounded-xl border border-emerald-300 bg-white text-xs font-bold">
                                    <option value="5">Rating 5 - Sangat Puas</option>
                                    <option value="4">Rating 4 - Puas</option>
                                    <option value="3">Rating 3 - Cukup</option>
                                    <option value="2">Rating 2 - Kurang</option>
                                    <option value="1">Rating 1 - Tidak Puas</option>
                                </select>
                                <input type="text" name="comment" placeholder="Komentar singkat..." class="sm:col-span-2 px-3 py-2 rounded-xl border border-emerald-300 bg-white text-xs">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Kirim Konfirmasi</button>
                        </form>
                    </div>
                @endif

                @if(!in_array($ticket->status, ['closed'], true))
                    <form action="{{ route('care.public.reply', $ticket->ticket_number) }}" method="POST" class="pt-3 border-t border-slate-100 flex gap-2">
                        @csrf
                        <input type="text" name="body" placeholder="Tulis balasan atau informasi tambahan..." class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Kirim Balasan</button>
                    </form>
                @endif
            </div>
        @endif
    </main>
</body>
</html>
