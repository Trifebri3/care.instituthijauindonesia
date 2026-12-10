<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CARE Central Dashboard</title>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#059669">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center">C</div>
                <div>
                    <div class="text-sm font-black text-slate-900">CARE Central Dashboard</div>
                    <div class="text-[10px] font-bold text-emerald-700">Unified Service Inbox &amp; SLA Monitor</div>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" onclick="enableCarePwaNotifications()" class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold cursor-pointer">
                    Notif PWA (<span id="care-unread-badge">{{ $unreadNotificationsCount ?? 0 }}</span>)
                </button>
                <button type="button" onclick="document.getElementById('admin-contact-panel').classList.toggle('hidden')" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Kontak &amp; Bidang Saya
                </button>
                <a href="{{ route('care.public.index') }}" class="text-xs font-bold text-slate-600 hover:text-emerald-700">Portal Publik</a>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
        @endif

        <!-- Panel Pengaturan Kontak WA, Email & Bidang Admin -->
        <div id="admin-contact-panel" class="hidden bg-white rounded-3xl border border-emerald-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Pengaturan Kontak WhatsApp, Email &amp; Bidang Admin</h2>
                    <p class="text-xs text-slate-500">Notifikasi Email &amp; PWA dikirim langsung saat tiket baru masuk ke bidang Anda. Pemberitahuan WhatsApp dikirim berkala setiap 5 jam sekali berisi jumlah tiket yang harus diselesaikan.</p>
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
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Total Tiket</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_tickets'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Belum Ditangani</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $stats['unhandled_tickets'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Sedang Diproses</div>
                <div class="text-2xl font-black text-sky-600 mt-1">{{ $stats['in_progress_tickets'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Selesai</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['completed_tickets'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Lewat SLA</div>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ $stats['sla_breached_tickets'] }}</div>
            </div>
        </div>

        <!-- Source Platforms Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h2 class="text-sm font-black text-slate-900">Sumber Platform Layanan</h2>
                <div class="space-y-2 text-xs">
                    @forelse($stats['by_platform'] as $plat => $cnt)
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                            <span class="font-bold uppercase text-slate-700">{{ $plat }}</span>
                            <span class="font-black text-emerald-700">{{ $cnt }} tiket</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada tiket masuk.</p>
                    @endforelse
                </div>
            </div>

            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h2 class="text-sm font-black text-slate-900">Filter Service Inbox</h2>
                <form method="GET" action="{{ route('care.admin.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="No. tiket / subjek / nama..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    <select name="source" class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                        <option value="">Semua Platform</option>
                        @foreach(['elearning', 'program', 'forum', 'alumni', 'public', 'whatsapp'] as $src)
                            <option value="{{ $src }}" @selected(request('source') === $src)>{{ strtoupper($src) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\Ticket::STATUSES as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <select name="department_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                        <option value="">Semua Unit</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Terapkan</button>
                </form>
            </div>
        </div>

        <!-- Service Inbox Table -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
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
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $t->status) }}</span>
                                    <div class="text-[10px] font-bold uppercase mt-1 {{ $t->priority === 'high' || $t->priority === 'urgent' ? 'text-rose-600' : 'text-slate-400' }}">{{ $t->priority }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="{{ $t->isSlaBreached() ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                        {{ optional($t->sla_due_at)->format('d M H:i') }}
                                    </div>
                                </td>
                                <td class="py-3 pl-3">
                                    <a href="{{ route('care.admin.ticket', $t->ticket_number) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">Kelola</a>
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
