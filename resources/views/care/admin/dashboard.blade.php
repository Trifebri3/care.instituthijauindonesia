<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CARE Melayani — Central Dashboard Institut Hijau Indonesia</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/webp" href="/logo-care.webp">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#059669">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col">
    <!-- Top Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 sm:h-8 w-auto object-contain shrink-0">
                    <span class="h-5 w-px bg-slate-200 shrink-0"></span>
                    <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 sm:h-8 sm:w-8 object-contain shrink-0">
                </div>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold text-slate-900 whitespace-nowrap">CARE <span class="text-emerald-700">Melayani</span></div>
                    <div class="hidden sm:block text-[11px] font-semibold text-slate-500 truncate">Central Service Dashboard &bull; SLA Monitor</div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                @if(auth()->user()->isSuperAdmin())
                    <button type="button" onclick="document.getElementById('superadmin-test-panel').classList.toggle('hidden')" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-[11px] sm:text-xs font-bold cursor-pointer whitespace-nowrap transition">
                        Uji Email &amp; WA
                    </button>
                @endif
                <form action="{{ route('care.admin.sync-elearning') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 text-[11px] sm:text-xs font-bold cursor-pointer whitespace-nowrap transition">
                        Sync E-Learning
                    </button>
                </form>
                <button type="button" onclick="enableCarePwaNotifications()" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] sm:text-xs font-bold cursor-pointer hover:bg-emerald-100 whitespace-nowrap transition">
                    Notif (<span id="care-unread-badge">{{ $unreadNotificationsCount ?? 0 }}</span>)
                </button>
                <button type="button" onclick="document.getElementById('admin-contact-panel').classList.toggle('hidden')" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] sm:text-xs font-bold cursor-pointer whitespace-nowrap transition">
                    Kontak
                </button>
                <a href="{{ route('care.public.index') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 whitespace-nowrap">Portal Publik</a>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] sm:text-xs font-bold cursor-pointer whitespace-nowrap">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Sidebar -->
        <aside class="lg:col-span-3 space-y-4">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-1.5 shadow-2xs">
                <div class="px-3 py-2 border-b border-slate-100 mb-2">
                    <div class="text-xs font-extrabold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-emerald-700 font-semibold truncate">{{ auth()->user()->department?->name ?? 'Semua Bidang' }}</div>
                </div>
                <a href="{{ route('care.admin.dashboard') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold {{ !request('status') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Semua Tiket (Inbox)</span>
                    <span class="px-2 py-0.5 rounded-full bg-white text-slate-700 text-[10px] font-black border border-slate-200">{{ $stats['total_tickets'] }}</span>
                </a>
                <a href="{{ route('care.admin.dashboard', ['status' => 'new']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold {{ request('status') === 'new' ? 'bg-amber-50 text-amber-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Tiket Baru (Belum Ditangani)</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">{{ $stats['unhandled_tickets'] }}</span>
                </a>
                <a href="{{ route('care.admin.dashboard', ['status' => 'in_progress']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold {{ request('status') === 'in_progress' ? 'bg-sky-50 text-sky-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Sedang Diproses</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black">{{ $stats['in_progress_tickets'] }}</span>
                </a>
                <a href="{{ route('care.admin.dashboard', ['status' => 'resolved']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold {{ request('status') === 'resolved' ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Selesai (Resolved)</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">{{ $stats['completed_tickets'] }}</span>
                </a>
            </div>

            <!-- Source Platform Breakdown -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-2xs">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Sumber Platform</h2>
                @php $totalSafe = max(1, $stats['total_tickets']); @endphp
                <div class="space-y-2.5 text-xs">
                    @forelse($stats['by_platform'] as $plat => $cnt)
                        @php $pct = round(($cnt / $totalSafe) * 100); @endphp
                        <div class="space-y-1">
                            <div class="flex items-center justify-between font-bold">
                                <span class="uppercase text-slate-700">{{ $plat }}</span>
                                <span class="text-emerald-700">{{ $cnt }} ({{ $pct }}%)</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada tiket masuk.</p>
                    @endforelse
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="lg:col-span-9 space-y-6 min-w-0">
            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">{{ session('error') }}</div>
            @endif

            @if(auth()->user()->isSuperAdmin())
                <!-- Menu Khusus Super Admin: Pengujian Email & WhatsApp -->
                <div id="superadmin-test-panel" class="hidden bg-white rounded-3xl border border-amber-200 p-6 space-y-4 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase tracking-wider mb-1">Menu Khusus Super Admin</span>
                            <h2 class="text-sm font-black text-slate-900">Pengujian Koneksi Email (SMTP) &amp; WhatsApp Gateway</h2>
                            <p class="text-xs text-slate-500">Pastikan pengiriman Email dan laporan berkala WA berjalan normal ({{ now()->format('d M Y H:i') }} WIB).</p>
                        </div>
                        <form action="{{ route('care.admin.wa-digest.run') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Jalankan Digest WA 5 Jam</button>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                        <!-- Form Test Email -->
                        <form action="{{ route('care.admin.test-email') }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                            @csrf
                            <div class="font-extrabold text-slate-900">1. Pengujian Pengiriman Email</div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Email Tujuan *</label>
                                <input type="email" name="email" value="{{ auth()->user()->email }}" placeholder="nama@email.com" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white" required>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Subjek (Opsional)</label>
                                <input type="text" name="subject" placeholder="[UJI COBA] Koneksi Email CARE Melayani IHI" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Isi Pesan (Opsional)</label>
                                <textarea name="message" rows="2" placeholder="Kosongkan untuk menggunakan pesan standar..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer transition">Kirim Email Uji Coba</button>
                        </form>

                        <!-- Form Test WhatsApp -->
                        <form action="{{ route('care.admin.test-whatsapp') }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                            @csrf
                            <div class="font-extrabold text-slate-900">2. Pengujian Pengiriman WhatsApp (Fonnte)</div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Nomor WhatsApp Tujuan (628...) *</label>
                                <input type="text" name="phone" value="{{ auth()->user()->whatsapp_number }}" placeholder="628123456789" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white" required>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Isi Pesan WA (Opsional)</label>
                                <textarea name="message" rows="4" placeholder="Kosongkan untuk menggunakan pesan standar..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold cursor-pointer transition">Kirim WhatsApp Uji Coba</button>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Panel Pengaturan Kontak WA, Email & Bidang Admin -->
            <div id="admin-contact-panel" class="hidden bg-white rounded-3xl border border-emerald-200 p-6 space-y-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-black text-slate-900">Pengaturan Kontak WhatsApp, Email &amp; Bidang Admin</h2>
                        <p class="text-xs text-slate-500">Notifikasi Email &amp; PWA dikirim langsung saat tiket baru masuk ke bidang Anda. Pemberitahuan WhatsApp dikirim berkala setiap 5 jam sekali.</p>
                    </div>
                    <form action="{{ route('care.admin.wa-digest.run') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Jalankan Cek Digest WA 5 Jam</button>
                    </form>
                </div>

                <form action="{{ route('care.admin.profile.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Email Notifikasi *</label>
                        <input type="email" name="email" value="{{ auth()->user()->email }}" class="w-full px-3 py-2 rounded-xl border border-slate-200" required>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Nomor WhatsApp (628...)</label>
                        <input type="text" name="whatsapp_number" value="{{ auth()->user()->whatsapp_number }}" placeholder="62812..." class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Bidang / Unit Layanan</label>
                        <select name="department_id" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                            <option value="">Semua Bidang</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected(auth()->user()->department_id == $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Keterangan Bidang / Program</label>
                        <input type="text" name="specialty_label" value="{{ auth()->user()->specialty_label }}" placeholder="Cth: Admin GLI / DTI" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center gap-4 pt-1 font-semibold text-slate-700">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="notify_email" value="1" @checked(auth()->user()->notify_email ?? true)> Notif Email Instan</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="notify_pwa" value="1" @checked(auth()->user()->notify_pwa ?? true)> Notif Aplikasi PWA</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="notify_whatsapp" value="1" @checked(auth()->user()->notify_whatsapp ?? true)> Ringkasan WA Tiap 5 Jam</label>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>

            <!-- Overview KPIs -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Total Tiket</div>
                    <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_tickets'] }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Belum Ditangani</div>
                    <div class="text-2xl font-black text-amber-600 mt-1">{{ $stats['unhandled_tickets'] }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Sedang Diproses</div>
                    <div class="text-2xl font-black text-sky-600 mt-1">{{ $stats['in_progress_tickets'] }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Selesai</div>
                    <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['completed_tickets'] }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Lewat SLA</div>
                    <div class="text-2xl font-black text-rose-600 mt-1">{{ $stats['sla_breached_tickets'] }}</div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Filter Service Inbox</h2>
                <form method="GET" action="{{ route('care.admin.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="No. tiket / subjek / nama..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    <select name="source" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                        <option value="">Semua Platform</option>
                        @foreach(['elearning', 'program', 'forum', 'alumni', 'public', 'whatsapp'] as $src)
                            <option value="{{ $src }}" @selected(request('source') === $src)>{{ strtoupper($src) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\Ticket::STATUSES as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <select name="department_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                        <option value="">Semua Unit</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Terapkan</button>
                </form>
            </div>

            <!-- Service Inbox Table -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                <h2 class="text-base font-black text-slate-900">Service Inbox Lintas Ekosistem</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                                <th class="py-2.5 pr-3">Tiket</th>
                                <th class="py-2.5 px-3">Pengaju</th>
                                <th class="py-2.5 px-3">Kategori &amp; Unit</th>
                                <th class="py-2.5 px-3">Prioritas &amp; Status</th>
                                <th class="py-2.5 px-3">Target SLA</th>
                                <th class="py-2.5 pl-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($tickets as $t)
                                @php
                                    $stClass = match($t->status) {
                                        'new' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'in_progress', 'assigned' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        'resolved', 'closed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'reopened' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 pr-3">
                                        <div class="font-black text-emerald-700">{{ $t->ticket_number }}</div>
                                        <div class="font-bold text-slate-900">{{ \Illuminate\Support\Str::limit($t->subject, 48) }}</div>
                                        <span class="text-[10px] font-bold uppercase text-slate-400">{{ $t->source_platform }}</span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-800">{{ $t->requester_name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $t->requester_email ?? $t->requester_phone ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-800">{{ $t->category?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $t->department?->name ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $stClass }}">{{ str_replace('_', ' ', $t->status) }}</span>
                                        <div class="text-[10px] font-bold uppercase mt-1 {{ in_array($t->priority, ['high', 'urgent']) ? 'text-rose-600' : 'text-slate-400' }}">{{ $t->priority }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="{{ $t->isSlaBreached() ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                            {{ optional($t->sla_due_at)->format('d M H:i') }}
                                        </div>
                                    </td>
                                    <td class="py-3 pl-3">
                                        <a href="{{ route('care.admin.ticket', $t->ticket_number) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700 transition">Kelola</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada tiket masuk.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $tickets->links() }}</div>
            </div>
        </main>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        function enableCarePwaNotifications() {
            if ('Notification' in window) {
                Notification.requestPermission().then(perm => {
                    if (perm === 'granted') {
                        new Notification('CARE IHI Aktif', { body: 'Notifikasi pengaduan & layanan baru akan muncul di sini.' });
                    }
                });
            }
            fetch('{{ route('care.admin.notifications.read') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            }).then(() => {
                const b = document.getElementById('care-unread-badge');
                if (b) b.textContent = '0';
            }).catch(() => {});
        }

        let lastNotifCount = {{ $unreadNotificationsCount ?? 0 }};
        setInterval(() => {
            fetch('{{ route('care.admin.notifications.unread') }}', { headers: { 'Accept': 'application/json' } })
                .then(r => r.ok ? r.json() : null)
                .then(d => {
                    if (!d) return;
                    const b = document.getElementById('care-unread-badge');
                    if (b) b.textContent = d.unread_count;
                    if (d.unread_count > lastNotifCount && d.notifications?.length && 'Notification' in window && Notification.permission === 'granted') {
                        const latest = d.notifications[0];
                        new Notification(latest.title, { body: latest.body, data: { url: latest.url } });
                    }
                    lastNotifCount = d.unread_count;
                })
                .catch(() => {});
        }, 30000);
    </script>
</body>
</html>
