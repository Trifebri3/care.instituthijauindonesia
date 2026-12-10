<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WhatsApp Service Queue — CARE Melayani</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/webp" href="/logo-care.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
    </style>
</head>
<body class="bg-[#f8faf9] text-slate-900 antialiased min-h-screen flex flex-col">

    <header class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('care.admin.dashboard') }}" class="flex items-center gap-2 shrink-0">
                    <img src="/logoihi.webp" alt="IHI" class="h-7 w-auto object-contain">
                    <span class="h-5 w-px bg-slate-200"></span>
                    <img src="/logo-care.webp" alt="CARE" class="h-7 w-7 object-contain">
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-900">WhatsApp</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">Sistem Antrian Terisolasi</span>
                    </div>
                    <div class="hidden sm:block text-[11px] text-slate-500">
                        Satu Pintu WA Official &bull; {{ $isSuper ? 'Super Admin (Kontrol Penuh)' : 'Admin Program (Pantau & Layani Program)' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('care.admin.dashboard') }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
                    &larr; Dashboard CARE
                </a>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-6 space-y-6">

        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- KPI Strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-400">Sedang Melayani</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['serving'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-400">Antrian Menunggu</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $stats['queued'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-400">Selesai Hari Ini</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['closed_today'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-400">Divisi Layanan Aktif</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['divisions'] }}</div>
            </div>
        </div>

        {{-- Live Queue & Chat Log Workspace --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left: Queue List --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">Antrian &amp; Log Sesi WhatsApp</h2>
                </div>

                <form method="GET" action="{{ route('care.admin.whatsapp.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Tiket / HP / NIP / Nama..."
                           class="px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-emerald-600">
                    <select name="division_id" class="px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="">Semua Divisi</option>
                        @foreach($divisions as $div)
                            <option value="{{ $div->id }}" @selected((string)request('division_id') === (string)$div->id)>{{ $div->name }}</option>
                        @endforeach
                    </select>
                    <div class="flex gap-1.5">
                        <select name="state" class="flex-1 px-2.5 py-2 rounded-xl border border-slate-200 bg-white">
                            <option value="">Semua Status</option>
                            <option value="serving" @selected(request('state') === 'serving')>Sedang Melayani</option>
                            <option value="queued" @selected(request('state') === 'queued')>Antrian</option>
                            <option value="closed" @selected(request('state') === 'closed')>Selesai</option>
                        </select>
                        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">Go</button>
                    </div>
                </form>

                <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                    @forelse($tickets as $item)
                        @php
                            $isSelected = $activeTicket && $activeTicket->id === $item->id;
                            $badgeClass = match($item->state) {
                                'serving' => 'bg-emerald-100 text-emerald-800',
                                'queued' => 'bg-amber-100 text-amber-800',
                                'closed' => 'bg-slate-100 text-slate-600',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <a href="{{ route('care.admin.whatsapp.index', array_merge(request()->query(), ['ticket' => $item->ticket_number])) }}"
                           class="block p-3.5 rounded-2xl transition {{ $isSelected ? 'bg-emerald-50/80 border border-emerald-200' : 'hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-mono text-xs font-extrabold text-slate-900">{{ $item->ticket_number }}</span>
                                    @if($item->queue_number)
                                        <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white text-[10px] font-black">Antrian #{{ $item->queue_number }}</span>
                                    @endif
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $badgeClass }}">
                                    {{ $item->state === 'serving' ? 'Sedang Melayani' : ($item->state === 'queued' ? 'Mengantri' : $item->state) }}
                                </span>
                            </div>
                            <div class="mt-1.5 text-xs font-bold text-slate-800 truncate">
                                {{ $item->verified_name ?: $item->sender_name ?: $item->sender_phone }}
                                @if($item->verified_nip)
                                    <span class="font-mono text-[10px] text-emerald-700">&bull; NIP: {{ $item->verified_nip }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 truncate">
                                {{ $item->division?->name ?? 'Memilih Menu' }}{{ $item->subdivision ? ' • ' . $item->subdivision->name : '' }}
                            </div>
                        </a>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">Belum ada antrian atau percakapan WhatsApp.</div>
                    @endforelse
                </div>

                <div>{{ $tickets->links() }}</div>
            </div>

            {{-- Right: Chat Log & Operator Desk --}}
            <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                @if(!$activeTicket)
                    <div class="py-20 text-center text-sm text-slate-400">Pilih tiket antrian di sebelah kiri untuk melihat log chat &amp; melayani pengguna.</div>
                @else
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-sm font-black text-slate-900">{{ $activeTicket->ticket_number }}</span>
                                @if($activeTicket->queue_number)
                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-900 text-white text-[10px] font-black">Antrian #{{ $activeTicket->queue_number }}</span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">{{ $activeTicket->state }}</span>
                            </div>
                            <div class="text-xs text-slate-600 mt-1">
                                <strong>{{ $activeTicket->verified_name ?: $activeTicket->sender_name ?: 'Tamu' }}</strong>
                                ({{ $activeTicket->sender_phone }})
                                @if($activeTicket->verified_email) &bull; {{ $activeTicket->verified_email }} @endif
                                @if($activeTicket->verified_nip) &bull; NIP: <strong class="font-mono">{{ $activeTicket->verified_nip }}</strong> @endif
                            </div>
                            <div class="text-[11px] text-emerald-700 font-semibold mt-0.5">
                                {{ $activeTicket->division?->name ?? '-' }}{{ $activeTicket->subdivision ? ' / ' . $activeTicket->subdivision->name : '' }}
                                @if($activeTicket->assigned_operator_name) &bull; Operator: {{ $activeTicket->assigned_operator_name }} @endif
                            </div>
                        </div>

                        @if($activeTicket->state === 'queued')
                            <form action="{{ route('care.admin.whatsapp.tickets.serve', $activeTicket) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold cursor-pointer shadow-sm">
                                    Panggil &amp; Layani Sekarang
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Chat Log Stream --}}
                    <div class="space-y-3 max-h-[380px] overflow-y-auto p-3 rounded-2xl bg-[#f4f7f5] border border-slate-200/70">
                        @foreach($activeTicket->logs as $log)
                            @php
                                $isOutgoing = in_array($log->sender_type, ['bot', 'operator'], true);
                                $isSystem = $log->sender_type === 'system';
                            @endphp
                            @if($isSystem)
                                <div class="text-center">
                                    <span class="inline-block px-3 py-1 rounded-full bg-slate-200/80 text-slate-700 text-[10px] font-bold">
                                        {{ $log->message }} &bull; {{ $log->created_at->format('H:i') }}
                                    </span>
                                </div>
                            @else
                                <div class="flex {{ $isOutgoing ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-[82%] rounded-2xl px-4 py-2.5 text-xs shadow-2xs {{ $log->sender_type === 'operator' ? 'bg-emerald-800 text-white' : ($log->sender_type === 'bot' ? 'bg-white border border-emerald-200 text-slate-800' : 'bg-white border border-slate-200 text-slate-900') }}">
                                        <div class="text-[10px] font-extrabold mb-1 {{ $log->sender_type === 'operator' ? 'text-emerald-200' : 'text-emerald-700' }}">
                                            {{ $log->sender_name ?: strtoupper($log->sender_type) }} &bull; {{ $log->created_at->format('d M H:i') }}
                                        </div>
                                        <div class="whitespace-pre-line leading-relaxed">{{ $log->message }}</div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Reply & Close Controls --}}
                    @if($activeTicket->state !== 'closed')
                        <div class="space-y-4 pt-2">
                            <form action="{{ route('care.admin.whatsapp.tickets.reply', $activeTicket) }}" method="POST" class="flex gap-2">
                                @csrf
                                <input type="text" name="message" required placeholder="Tulis balasan ke WhatsApp pengguna via WA Official..."
                                       class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-emerald-600">
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold cursor-pointer">
                                    Kirim WA
                                </button>
                            </form>

                            <form action="{{ route('care.admin.whatsapp.tickets.close', $activeTicket) }}" method="POST" class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-2.5">
                                @csrf
                                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-amber-900">
                                    Selesaikan Layanan (Wajib Komentar Akhir)
                                </label>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="text" name="closing_comment" required placeholder="cth: Kendala login selesai & akun sudah direset."
                                           class="flex-1 px-3.5 py-2 rounded-xl border border-amber-200 bg-white text-xs focus:outline-none focus:border-amber-500">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer shrink-0">
                                        Selesai &amp; Tutup Antrian
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="font-extrabold text-slate-800">Layanan Selesai ({{ optional($activeTicket->closed_at)->format('d M Y H:i') }})</div>
                            <div class="text-slate-600 mt-1">Komentar Akhir: <strong>{{ $activeTicket->closing_comment }}</strong></div>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        {{-- Super Admin Configuration: Divisions, Subdivisions, Operators, & Simulator --}}
        @if($isSuper)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- 1. Buat Divisi Custom --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">1. Buat Divisi / Layanan WA</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Divisi muncul otomatis di menu awal bot WhatsApp.</p>
                    </div>
                    <form action="{{ route('care.admin.whatsapp.divisions.store') }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Divisi (cth: Layanan IT & Lupa Password)"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                        <input type="text" name="description" placeholder="Deskripsi singkat layanan"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                        <select name="program_id" onchange="const wrap = document.getElementById('custom-program-wrap'); if(this.value === 'custom'){ wrap.classList.remove('hidden'); this.form.program_name.value = ''; } else { wrap.classList.add('hidden'); this.form.program_name.value = this.options[this.selectedIndex].dataset.name || ''; }"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white">
                            <option value="">-- Umum / Non-Program (Semua Admin Program tidak akses) --</option>
                            @foreach($portalPrograms as $prog)
                                <option value="{{ $prog->id }}" data-name="{{ $prog->name }}">Program: {{ $prog->name }}</option>
                            @endforeach
                            <option value="custom">+ Buat Program Tambahan (Di luar Web Program)</option>
                        </select>
                        <div id="custom-program-wrap" class="hidden">
                            <input type="text" name="custom_program_name" placeholder="Nama Program Tambahan (cth: Program Magang / Daring Khusus)"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/40 focus:outline-none focus:border-emerald-600">
                        </div>
                        <input type="hidden" name="program_name" value="">
                        <label class="flex items-center gap-2 text-slate-700 font-semibold">
                            <input type="checkbox" name="requires_identity_verification" value="1" checked class="rounded border-slate-300">
                            <span>Minta Verifikasi NIP / Email / Nama</span>
                        </label>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold cursor-pointer">
                            Simpan Divisi
                        </button>
                    </form>

                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        @foreach($divisions as $div)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-start justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $div->name }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $div->program_name ? 'Program: ' . $div->program_name : 'Layanan Umum/IT' }}
                                        &bull; {{ $div->subdivisions->count() }} Bidang &bull; {{ $div->operators->count() }} Operator
                                    </div>
                                </div>
                                <form action="{{ route('care.admin.whatsapp.divisions.delete', $div) }}" method="POST" onsubmit="return confirm('Hapus divisi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-bold text-[11px] hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 2. Tambah Bidang Custom & Delegasi Nomor WA Operator --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">2. Bidang &amp; Delegasi Operator WA</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tambahkan sub-bidang (opsional) dan nomor WA operator yang melayani.</p>
                    </div>

                    <form action="{{ route('care.admin.whatsapp.subdivisions.store') }}" method="POST" class="space-y-2.5 text-xs p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                        @csrf
                        <div class="font-bold text-slate-700">Tambah Bidang dalam Divisi</div>
                        <select name="wa_division_id" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="name" required placeholder="Nama Bidang (cth: Pendaftaran / Sertifikat)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">Tambah Bidang</button>
                    </form>

                    <form action="{{ route('care.admin.whatsapp.operators.store') }}" method="POST" class="space-y-2.5 text-xs p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                        @csrf
                        <div class="font-bold text-emerald-900">Delegasikan Nomor WA Operator</div>
                        <select name="wa_division_id" required class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-white">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="name" required placeholder="Nama Operator" class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-white">
                        <input type="text" name="phone" required placeholder="Nomor WA (cth: 628123456789)" class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-white">
                        <button type="submit" class="w-full py-2 rounded-xl bg-emerald-700 text-white font-bold cursor-pointer">Delegasikan Operator</button>
                    </form>

                    <div class="space-y-1.5 max-h-48 overflow-y-auto">
                        @foreach($divisions as $div)
                            @foreach($div->operators as $op)
                                <div class="flex items-center justify-between text-xs p-2.5 rounded-xl border border-slate-200">
                                    <div>
                                        <span class="font-bold text-slate-900">{{ $op->name }}</span>
                                        <span class="font-mono text-emerald-700 ml-1">{{ $op->phone }}</span>
                                        <div class="text-[10px] text-slate-500">{{ $div->name }}</div>
                                    </div>
                                    <form action="{{ route('care.admin.whatsapp.operators.delete', $op) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 text-[11px] font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                {{-- 3. Panduan Webhook & Simulator Chat --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">3. Webhook &amp; Simulator Chat</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pasang URL Webhook di Fonnte ke endpoint terisolasi ini:</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-900 text-emerald-300 font-mono text-[11px] break-all">
                        {{ url('/api/whatsapp/webhook') }}
                    </div>

                    <div class="p-3 rounded-xl border text-[11px] space-y-1 {{ $fonnteConfigured ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                        <div class="font-extrabold">Status Koneksi Fonnte: {{ $fonnteConfigured ? 'FONNTE_TOKEN Terisi' : 'FONNTE_TOKEN KOSONG di .env!' }}</div>
                        <div>Webhook Masuk Terakhir: <strong>{{ $lastWebhook ? $lastWebhook['at'] . ' (' . $lastWebhook['sender'] . ': ' . $lastWebhook['message'] . ')' : 'Belum ada webhook masuk dari Fonnte' }}</strong></div>
                        <div>Balasan WA Terakhir: <strong>{{ $lastDispatch ? ($lastDispatch['ok'] ? 'TERKIRIM - ' : 'GAGAL - ') . $lastDispatch['detail'] : 'Belum ada pengiriman' }}</strong></div>
                    </div>

                    <form action="{{ route('care.admin.whatsapp.operational-hours.update') }}" method="POST" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5 text-xs">
                        @csrf
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Jam Operasional (WIB)</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isWithinHours ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $isWithinHours ? 'Sedang Buka' : 'Di Luar Jam Kerja' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Jam Buka</label>
                                <input type="time" name="start" value="{{ $operationalHours['start'] ?? '08:00' }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Jam Tutup</label>
                                <input type="time" name="end" value="{{ $operationalHours['end'] ?? '16:00' }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-[11px] font-semibold text-slate-700">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($operationalHours['enabled'])) class="rounded border-slate-300">
                            <span>Aktifkan info di luar jam operasional</span>
                        </label>
                        <button type="submit" class="w-full py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold cursor-pointer">
                            Simpan Jam Operasional
                        </button>
                    </form>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1">
                        <div class="font-bold text-slate-800">Perintah Operator via WhatsApp Pribadi:</div>
                        <div>&bull; <code class="font-mono font-bold">#NEXT</code> — Panggil antrian berikutnya</div>
                        <div>&bull; <code class="font-mono font-bold">#SELESAI komentar</code> — Tutup sesi + komentar akhir</div>
                        <div>&bull; Balas langsung chat — Teruskan jawaban ke user</div>
                    </div>

                    <form action="{{ route('care.admin.whatsapp.simulate') }}" method="POST" class="space-y-2.5 text-xs pt-2 border-t border-slate-100">
                        @csrf
                        <div class="font-bold text-slate-800">Uji Coba Simulator Pesan Masuk</div>
                        <input type="text" name="phone" required value="628111222333" placeholder="No. WA Pengirim"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                        <input type="text" name="message" required placeholder="Pesan (cth: Halo, atau 1, atau email)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                            Kirim Simulasi Chat
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </main>
</body>
</html>
