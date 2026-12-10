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
<body class="bg-[#f8faf9] text-slate-900 antialiased min-h-screen flex flex-col">
    @php
        $isSuper = auth()->user()->isSuperAdmin();
        $view = $activeView ?? 'inbox';
    @endphp

    <!-- Clean Top Header -->
    <header class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 sm:h-8 w-auto object-contain shrink-0">
                    <span class="h-5 w-px bg-slate-200 shrink-0"></span>
                    <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 sm:h-8 sm:w-8 object-contain shrink-0">
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs sm:text-sm font-extrabold text-slate-900 whitespace-nowrap">CARE <span class="text-emerald-700">Melayani</span></span>
                        <span class="hidden md:inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $isSuper ? 'bg-slate-900 text-white' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $isSuper ? 'Super Admin' : 'Admin Program' }}
                        </span>
                    </div>
                    <div class="hidden sm:block text-[11px] font-semibold text-slate-500 truncate">Central Service Dashboard &bull; {{ now()->format('d M Y H:i') }} WIB</div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <button type="button" onclick="enableCarePwaNotifications()" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] sm:text-xs font-bold cursor-pointer hover:bg-emerald-100 whitespace-nowrap transition">
                    Notif (<span id="care-unread-badge">{{ $unreadNotificationsCount ?? 0 }}</span>)
                </button>
                <a href="{{ route('care.public.index') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 whitespace-nowrap">Portal Publik</a>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] sm:text-xs font-bold cursor-pointer whitespace-nowrap">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Sidebar Navigation (Separated Clean Menus) -->
        <aside class="lg:col-span-3 space-y-4">
            <!-- User Card -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-2xs">
                <div class="text-xs font-extrabold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                <div class="text-[11px] text-emerald-700 font-semibold truncate mt-0.5">
                    {{ $isSuper ? 'Akses Penuh • Semua Unit & Program' : (auth()->user()->department?->name ?? 'Pengelola Program') }}
                </div>
            </div>

            <!-- Menu 1: Antrean Layanan -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-3.5 space-y-1 shadow-2xs">
                <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Antrean Layanan</div>

                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox']) }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition {{ $view === 'inbox' && !request('status') && !request('sla') && empty($selectedProgramId) ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-50' }}">
                    <span>Semua Tiket (Inbox)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $view === 'inbox' && !request('status') && !request('sla') && empty($selectedProgramId) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $stats['total_tickets'] }}</span>
                </a>

                <a href="{{ route('care.admin.whatsapp.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-extrabold transition bg-emerald-50/80 text-emerald-900 border border-emerald-200/80 hover:bg-emerald-100">
                    <span>WhatsApp</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-black">Antrian</span>
                </a>

                @if($isSuper)
                    <!-- HIGHLIGHT KHUSUS LAYANAN IT (SUPER ADMIN ONLY) -->
                    <a href="{{ route('care.admin.dashboard', ['view' => 'it']) }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-extrabold transition {{ $view === 'it' ? 'bg-sky-600 text-white shadow-xs' : 'bg-sky-50/80 text-sky-900 border border-sky-200/80 hover:bg-sky-100' }}">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Layanan &amp; Kendala IT</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $view === 'it' ? 'bg-white/25 text-white' : 'bg-sky-600 text-white' }}">{{ $itStats['open'] }}</span>
                    </a>
                @endif

                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox', 'status' => 'new']) }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ request('status') === 'new' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Tiket Baru</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">{{ $stats['unhandled_tickets'] }}</span>
                </a>

                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox', 'status' => 'in_progress']) }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ request('status') === 'in_progress' ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Sedang Diproses</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black">{{ $stats['in_progress_tickets'] }}</span>
                </a>

                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox', 'sla' => 'breached']) }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ request('sla') === 'breached' ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Lewat Batas SLA</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-black">{{ $stats['sla_breached_tickets'] }}</span>
                </a>

                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox', 'status' => 'resolved']) }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ request('status') === 'resolved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span>Selesai (Resolved)</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">{{ $stats['completed_tickets'] }}</span>
                </a>
            </div>

            @if(!$isSuper && isset($managedProgramsList) && $managedProgramsList->isNotEmpty())
                <!-- Menu Program yang Dikelola (Admin Program Multi-Program) -->
                <div class="bg-white rounded-3xl border border-emerald-200/80 p-3.5 space-y-1 shadow-2xs">
                    <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Program yang Dikelola</div>
                    <a href="{{ route('care.admin.dashboard', ['view' => 'inbox']) }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ empty($selectedProgramId) && $view === 'inbox' ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                        <span>Semua Program Saya</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">{{ $managedProgramsList->count() }}</span>
                    </a>
                    @foreach($managedProgramsList as $mp)
                        <a href="{{ route('care.admin.dashboard', ['view' => 'inbox', 'program_id' => $mp->id]) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-bold transition {{ (int) ($selectedProgramId ?? 0) === (int) $mp->id ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span class="truncate">{{ $mp->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black shrink-0 {{ (int) ($selectedProgramId ?? 0) === (int) $mp->id ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $mp->count }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            <!-- Menu 2: Pengaturan & Alat Admin (Separated Menus) -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-3.5 space-y-1 shadow-2xs">
                <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Menu &amp; Pengaturan</div>

                <a href="{{ route('care.admin.dashboard', ['view' => 'contacts']) }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ $view === 'contacts' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Kontak WA &amp; Email Saya</span>
                </a>

                @if($isSuper)
                    <a href="{{ route('care.admin.dashboard', ['view' => 'analytics']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ $view === 'analytics' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Ringkasan Kategori &amp; SLA</span>
                    </a>

                    <a href="{{ route('care.admin.dashboard', ['view' => 'diagnostics']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ $view === 'diagnostics' ? 'bg-amber-600 text-white' : 'text-amber-900 bg-amber-50/70 hover:bg-amber-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Uji Email &amp; WhatsApp</span>
                    </a>

                    <a href="{{ route('care.admin.dashboard', ['view' => 'integrations']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ $view === 'integrations' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Integrasi API &amp; Sync</span>
                    </a>
                @endif
            </div>

            <!-- Source Platform Mini Breakdown -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-2xs">
                <h2 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Sumber Platform</h2>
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

        <!-- Main Content Area (Renders ONLY the active menu) -->
        <main class="lg:col-span-9 space-y-6 min-w-0">
            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">{{ session('error') }}</div>
            @endif

            @if($view === 'contacts')
                <!-- MENU: Kontak WA & Email Saya -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-5 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h1 class="text-lg font-black text-slate-900">Pengaturan Kontak WhatsApp, Email &amp; Bidang</h1>
                            <p class="text-xs text-slate-500 mt-0.5">Notifikasi Email &amp; PWA dikirim langsung saat tiket masuk. Pengingat WhatsApp dikirim setiap 5 jam sekali.</p>
                        </div>
                        <form action="{{ route('care.admin.wa-digest.run') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Jalankan Digest WA 5 Jam</button>
                        </form>
                    </div>

                    <form action="{{ route('care.admin.profile.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        @csrf
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Email Notifikasi *</label>
                            <input type="email" name="email" value="{{ auth()->user()->email }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200" required>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nomor WhatsApp (628...)</label>
                            <input type="text" name="whatsapp_number" value="{{ auth()->user()->whatsapp_number }}" placeholder="62812..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Bidang / Unit Layanan</label>
                            <select name="department_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white">
                                <option value="">Semua Bidang</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected(auth()->user()->department_id == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Keterangan Bidang / Program</label>
                            <input type="text" name="specialty_label" value="{{ auth()->user()->specialty_label }}" placeholder="Cth: Admin GLI / DTI" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap items-center gap-5 pt-2 font-semibold text-slate-700">
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="notify_email" value="1" @checked(auth()->user()->notify_email ?? true)> Notif Email Instan</label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="notify_pwa" value="1" @checked(auth()->user()->notify_pwa ?? true)> Notif Aplikasi PWA</label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="notify_whatsapp" value="1" @checked(auth()->user()->notify_whatsapp ?? true)> Ringkasan WA Tiap 5 Jam</label>
                        </div>
                        <div class="sm:col-span-2 pt-2">
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer transition">Simpan Pengaturan Kontak</button>
                        </div>
                    </form>
                </div>

            @elseif($view === 'diagnostics' && $isSuper)
                <!-- MENU SUPER ADMIN: Uji Email & WhatsApp -->
                <div class="bg-white rounded-3xl border border-amber-200 p-6 sm:p-8 space-y-5 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase tracking-wider mb-1">Menu Khusus Super Admin</span>
                            <h1 class="text-lg font-black text-slate-900">Pengujian Koneksi Email (SMTP) &amp; WhatsApp Gateway</h1>
                            <p class="text-xs text-slate-500 mt-0.5">Uji langsung pengiriman notifikasi Email dan WhatsApp Fonnte ({{ now()->format('d M Y H:i') }} WIB).</p>
                        </div>
                        <form action="{{ route('care.admin.wa-digest.run') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">Jalankan Digest WA 5 Jam</button>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                        <form action="{{ route('care.admin.test-email') }}" method="POST" class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                            @csrf
                            <div class="font-extrabold text-sm text-slate-900">1. Pengujian Pengiriman Email</div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Email Tujuan *</label>
                                <input type="email" name="email" value="{{ auth()->user()->email }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white" required>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Subjek (Opsional)</label>
                                <input type="text" name="subject" placeholder="[UJI COBA] Koneksi Email CARE Melayani IHI" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Isi Pesan (Opsional)</label>
                                <textarea name="message" rows="3" placeholder="Kosongkan untuk pesan standar..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer transition">Kirim Email Uji Coba</button>
                        </form>

                        <form action="{{ route('care.admin.test-whatsapp') }}" method="POST" class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                            @csrf
                            <div class="font-extrabold text-sm text-slate-900">2. Pengujian Pengiriman WhatsApp (Fonnte)</div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Nomor WhatsApp Tujuan (628...) *</label>
                                <input type="text" name="phone" value="{{ auth()->user()->whatsapp_number }}" placeholder="628123456789" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white" required>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Isi Pesan WA (Opsional)</label>
                                <textarea name="message" rows="5" placeholder="Kosongkan untuk pesan standar..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold cursor-pointer transition">Kirim WhatsApp Uji Coba</button>
                        </form>
                    </div>
                </div>

            @elseif($view === 'analytics' && $isSuper)
                <!-- MENU SUPER ADMIN: Ringkasan Kategori & SLA -->
                <div class="space-y-6">
                    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                        <h1 class="text-lg font-black text-slate-900">Ringkasan Layanan Per Kategori &amp; Layanan IT</h1>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($stats['by_category'] as $catStat)
                                <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50/70">
                                    <div class="text-xs font-bold text-slate-500">{{ $catStat['name'] }}</div>
                                    <div class="text-2xl font-black text-slate-900 mt-1">{{ $catStat['count'] }} <span class="text-xs font-semibold text-slate-400">tiket</span></div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="bg-gradient-to-r from-sky-900 to-slate-900 text-white rounded-3xl p-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-sky-300">Highlight Khusus Layanan IT</div>
                            <div class="text-lg font-black mt-1">{{ $itStats['open'] }} Tiket IT Aktif &bull; {{ $itStats['resolved'] }} Selesai (dari {{ $itStats['total'] }} Total)</div>
                        </div>
                        <a href="{{ route('care.admin.dashboard', ['view' => 'it']) }}" class="px-5 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-extrabold text-xs transition">Kelola Tiket IT &rarr;</a>
                    </div>
                </div>

            @elseif($view === 'integrations' && $isSuper)
                <!-- MENU SUPER ADMIN: Integrasi API & Sync -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-5 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h1 class="text-lg font-black text-slate-900">Integrasi API &amp; Sinkronisasi Ekosistem</h1>
                            <p class="text-xs text-slate-500 mt-0.5">Status koneksi platform yang terhubung ke CARE Gateway serta sinkronisasi manual data E-Learning.</p>
                        </div>
                        <form action="{{ route('care.admin.sync-elearning') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold cursor-pointer transition">Sync Pengaduan E-Learning Sekarang</button>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        @foreach($apiClients as $client)
                            <div class="p-4 rounded-2xl border border-slate-200/80 flex items-center justify-between">
                                <div>
                                    <div class="font-extrabold text-slate-900">{{ $client->name }}</div>
                                    <div class="text-[11px] text-slate-400 uppercase mt-0.5">Platform: {{ $client->platform_slug }} &bull; Prefix: {{ $client->api_key_prefix }}***</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $client->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $client->is_active ? 'TERHUBUNG' : 'NONAKTIF' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

            @else
                <!-- MENU UTAMA: INBOX / HIGHLIGHT LAYANAN IT -->
                @if($isSuper)
                    <!-- Highlight Khusus Layanan IT -->
                    <div class="rounded-3xl bg-gradient-to-r from-sky-900 via-slate-900 to-emerald-950 text-white p-5 sm:p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-500/20 border border-sky-400/40 text-sky-200 text-[10px] font-extrabold uppercase tracking-wider">
                                    Highlight Layanan IT &amp; DTI
                                </span>
                                @if($itStats['urgent'] > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold uppercase">
                                        {{ $itStats['urgent'] }} Prioritas Tinggi/Urgent
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-base sm:text-lg font-black">
                                {{ $view === 'it' ? 'Antrean Khusus Kendala IT & Technical Support' : 'Pantauan Cepat Kendala IT & Sistem' }}
                            </h2>
                            <p class="text-xs text-slate-300">
                                <strong>{{ $itStats['open'] }}</strong> tiket IT aktif perlu ditangani &bull; <strong>{{ $itStats['resolved'] }}</strong> selesai &bull; Total <strong>{{ $itStats['total'] }}</strong> laporan IT.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($view === 'it')
                                <a href="{{ route('care.admin.dashboard', ['view' => 'inbox']) }}" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-extrabold transition">
                                    Lihat Semua Tiket
                                </a>
                            @else
                                <a href="{{ route('care.admin.dashboard', ['view' => 'it']) }}" class="px-4 py-2.5 rounded-xl bg-sky-400 hover:bg-sky-300 text-slate-950 text-xs font-extrabold transition">
                                    Fokus Tiket IT ({{ $itStats['open'] }}) &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Overview KPIs -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 sm:gap-4">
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
                        <input type="hidden" name="view" value="{{ $view }}">
                        @if(!empty($selectedProgramId))
                            <input type="hidden" name="program_id" value="{{ $selectedProgramId }}">
                        @endif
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
                <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-black text-slate-900">
                            {{ $view === 'it' ? 'Daftar Tiket Layanan & Kendala IT' : 'Service Inbox Lintas Ekosistem' }}
                        </h2>
                        <span class="text-xs font-bold text-slate-400">Menampilkan {{ $tickets->count() }} dari {{ $tickets->total() }}</span>
                    </div>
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
                                        $isItTicket = ($t->category?->slug === 'technical_support') || ($t->department?->code === 'DTI');
                                        $stClass = match($t->status) {
                                            'new' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'in_progress', 'assigned' => 'bg-sky-50 text-sky-800 border-sky-200',
                                            'resolved', 'closed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                            'reopened' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 {{ $isItTicket ? 'bg-sky-50/30' : '' }}">
                                        <td class="py-3 pr-3">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-black text-emerald-700">{{ $t->ticket_number }}</span>
                                                @if($isItTicket)
                                                    <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-black uppercase">IT</span>
                                                @endif
                                            </div>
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
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <div class="{{ $t->isSlaBreached() ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                                {{ optional($t->sla_due_at)->format('d M H:i') }}
                                            </div>
                                        </td>
                                        <td class="py-3 pl-3">
                                            <div class="flex items-center gap-1.5">
                                                <a href="{{ route('care.admin.ticket', $t->ticket_number) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700 whitespace-nowrap transition">Kelola</a>
                                                @if(!in_array($t->status, ['resolved', 'closed'], true))
                                                    <form action="{{ route('care.admin.ticket.quick-resolve', $t->ticket_number) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-emerald-800 text-white text-[11px] font-bold cursor-pointer whitespace-nowrap transition" title="Tandai Selesai">Selesai</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada tiket pada kategori ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div>{{ $tickets->links() }}</div>
                </div>
            @endif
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
