<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CARE Melayani — Pusat Layanan Terpadu Institut Hijau Indonesia</title>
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
    <!-- Top Navbar -->
    <header class="bg-white/95 backdrop-blur border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('care.public.index') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 sm:h-9 w-auto object-contain shrink-0">
                    <span class="h-5 sm:h-6 w-px bg-slate-200 shrink-0"></span>
                    <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 sm:h-9 sm:w-9 object-contain shrink-0">
                </div>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold text-slate-900 leading-none tracking-tight whitespace-nowrap">CARE <span class="text-emerald-700">Melayani</span></div>
                    <div class="hidden sm:block text-[11px] font-semibold text-slate-500 mt-0.5 truncate">Institut Hijau Indonesia &bull; Pusat Layanan Terpadu</div>
                </div>
            </a>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <a href="{{ route('care.public.track') }}" class="px-2.5 sm:px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] sm:text-xs font-bold text-slate-700 whitespace-nowrap transition">Lacak Tiket</a>
                @auth
                    <a href="{{ route('care.public.my-tickets') }}" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] sm:text-xs font-bold text-emerald-800 hover:bg-emerald-100 whitespace-nowrap transition">Tiket Saya</a>
                @else
                    <a href="{{ route('sso.login') }}" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] sm:text-xs font-bold shadow-xs whitespace-nowrap transition">Masuk SSO</a>
                @endauth
                <a href="{{ route('login') }}" class="hidden md:inline-flex px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold whitespace-nowrap transition">Portal Petugas</a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 py-6 sm:py-8 md:py-10 space-y-8 sm:space-y-10">
        <!-- Welcome Hero Banner -->
        <section class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white rounded-3xl p-5 sm:p-7 md:p-11 shadow-xl">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-emerald-100 text-[11px] font-bold uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Every Request Matters &bull; Every Service Connected
                    </span>
                    <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight leading-tight">
                        Selamat Datang di Pusat Layanan &amp; Bantuan Terpadu CARE Melayani
                    </h1>
                    <p class="text-sm text-emerald-100/90 leading-relaxed max-w-2xl">
                        Satu pintu resmi untuk konsultasi program, bantuan teknis E-Learning &amp; Green Forum, permohonan surat/perizinan, aspirasi pembaruan, hingga kerja sama kemitraan Institut Hijau Indonesia.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="#form-layanan" class="px-5 py-2.5 rounded-xl bg-white text-emerald-900 hover:bg-emerald-50 font-extrabold text-xs shadow-sm transition">
                            Ajukan Layanan Sekarang
                        </a>
                        @guest
                            <a href="{{ route('sso.login') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600/40 hover:bg-emerald-600/60 border border-emerald-400/40 text-white font-bold text-xs transition">
                                Login Akun Peserta / Alumni (SSO)
                            </a>
                        @endguest
                    </div>
                </div>

                <!-- Quick Ticket Tracker Card -->
                <div class="lg:col-span-5 bg-white/10 backdrop-blur-md rounded-2xl border border-white/20 p-5 space-y-3">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-200">Lacak Status Permintaan Anda</div>
                    <p class="text-xs text-emerald-100/80">Sudah memiliki nomor tiket? Masukkan nomor tiket Anda untuk memantau progres penanganan dan membalas petugas.</p>
                    <form action="{{ route('care.public.track') }}" method="GET" class="flex gap-2">
                        <input type="text" name="ticket_number" placeholder="Contoh: CARE-2026-0001" class="min-w-0 flex-1 px-3.5 py-2.5 rounded-xl bg-white text-slate-900 text-xs font-bold placeholder:text-slate-400 focus:outline-none" required>
                        <button type="submit" class="shrink-0 px-3.5 sm:px-4 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-emerald-950 font-extrabold text-xs cursor-pointer whitespace-nowrap transition">Cek</button>
                    </form>
                    <div class="text-[11px] text-emerald-200/90 pt-1">
                        Terhubung ke: <strong>Program</strong> &bull; <strong>E-Learning</strong> &bull; <strong>Green Forum</strong> &bull; <strong>Alumni</strong> &bull; <strong>Publik</strong>
                    </div>
                </div>
            </div>
        </section>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
                @foreach($errors->all() as $err) <div>- {{ $err }}</div> @endforeach
            </div>
        @endif

        <!-- 6 Interactive Service Category Cards -->
        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Pilih Jenis Layanan yang Dibutuhkan</h2>
                    <p class="text-xs text-slate-500">Klik salah satu kartu kategori di bawah untuk langsung mengisi formulir sesuai jenis layanan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($categories as $cat)
                    @php
                        $slugKey = strtolower($cat->slug . ' ' . $cat->name);
                        $cardMeta = match (true) {
                            str_contains($slugKey, 'konsul') || str_contains($slugKey, 'consult') => [
                                'bg' => 'bg-emerald-100 text-emerald-700',
                                'badge' => 'bg-emerald-50 text-emerald-700',
                                'path' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
                            ],
                            str_contains($slugKey, 'aduan') || str_contains($slugKey, 'complaint') => [
                                'bg' => 'bg-rose-100 text-rose-700',
                                'badge' => 'bg-rose-50 text-rose-700',
                                'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                            ],
                            str_contains($slugKey, 'tech') || str_contains($slugKey, 'teknis') => [
                                'bg' => 'bg-sky-100 text-sky-700',
                                'badge' => 'bg-sky-50 text-sky-700',
                                'path' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                            ],
                            str_contains($slugKey, 'izin') || str_contains($slugKey, 'permohon') || str_contains($slugKey, 'permit') => [
                                'bg' => 'bg-amber-100 text-amber-700',
                                'badge' => 'bg-amber-50 text-amber-700',
                                'path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                            ],
                            str_contains($slugKey, 'aspira') || str_contains($slugKey, 'saran') => [
                                'bg' => 'bg-violet-100 text-violet-700',
                                'badge' => 'bg-violet-50 text-violet-700',
                                'path' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
                            ],
                            default => [
                                'bg' => 'bg-teal-100 text-teal-700',
                                'badge' => 'bg-teal-50 text-teal-700',
                                'path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                            ],
                        };
                    @endphp
                    <button type="button" onclick="selectCareCategory('{{ $cat->slug }}')"
                            class="text-left p-5 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-md transition group cursor-pointer flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-2xl {{ $cardMeta['bg'] }} flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-2xs">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $cardMeta['path'] }}"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="inline-block px-2.5 py-0.5 rounded-lg {{ $cardMeta['badge'] }} text-[11px] font-extrabold group-hover:bg-emerald-600 group-hover:text-white transition">
                                            {{ $cat->name }}
                                        </span>
                                        <div class="text-[10px] font-bold text-slate-400 mt-1">Target SLA {{ round($cat->sla_resolution_minutes / 60) }} Jam</div>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $cat->description }}</p>
                        </div>
                        <div class="text-[11px] font-bold text-emerald-700 group-hover:translate-x-1 transition-transform">
                            Ajukan layanan ini &rarr;
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- Main Form + Quick FAQ -->
        <section id="form-layanan" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/80 p-6 md:p-8 shadow-xs space-y-5">
                @auth
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-extrabold text-slate-900">Formulir Permintaan Layanan &amp; Pengaduan</h2>
                    <p class="text-xs text-slate-500 mt-1">Isi data dengan lengkap agar tim unit terkait dapat merespons dengan cepat. Nomor tiket otomatis dikirim ke email Anda.</p>
                </div>

                <form action="{{ route('care.public.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" name="requester_name" value="{{ old('requester_name', auth()->user()?->name) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Aktif *</label>
                            <input type="email" name="requester_email" value="{{ old('requester_email', auth()->user()?->email) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp (Notifikasi Status)</label>
                            <input type="text" name="requester_phone" value="{{ old('requester_phone', auth()->user()?->whatsapp_number) }}" placeholder="628..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Platform / Layanan Terkait *</label>
                            <select name="source" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                                <option value="public">Layanan Publik / Umum</option>
                                <option value="program">Portal Program &amp; Pendaftaran</option>
                                <option value="elearning">E-Learning LMS &amp; Kelas</option>
                                <option value="forum">Green Forum</option>
                                <option value="alumni">Portal Alumni &amp; Sertifikat</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Layanan *</label>
                            <select id="care-service-type" name="service_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sub-Topik Spesifik</label>
                            <select name="sub_topic" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                                <option value="Konsultasi Pendaftaran / Program">Konsultasi Program / Beasiswa</option>
                                <option value="Kendala Login / Akun SSO">Kendala Login / Akun SSO</option>
                                <option value="Kendala Upload Berkas / Kuis">Kendala Upload Berkas / Kuis</option>
                                <option value="Permohonan Surat / Perizinan">Permohonan Surat / Perizinan</option>
                                <option value="Kemitraan & Kunjungan Lembaga">Kemitraan &amp; Kunjungan</option>
                                <option value="Saran Pembaharuan Sistem">Saran Pembaharuan Sistem</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tingkat Urgensi</label>
                            <select name="priority" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                                <option value="normal">Normal</option>
                                <option value="low">Rendah</option>
                                <option value="high">Tinggi</option>
                                <option value="urgent">Mendesak (Urgent)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Subjek / Judul Permintaan *</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Cth: Kendala akses materi kelas E-Learning atau permohonan surat pengantar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Lengkap *</label>
                        <textarea name="description" rows="4" placeholder="Jelaskan kronologi, nama program/kelas, atau kebutuhan Anda secara detail..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Bukti / Dokumen / Screenshot (Opsional, maks 5MB)</label>
                        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm cursor-pointer transition">
                        Kirim Permintaan ke CARE
                    </button>
                </form>
                @else
                <div class="py-8 px-4 text-center space-y-4">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-700 mx-auto flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <div class="space-y-1.5 max-w-md mx-auto">
                        <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider">
                            Khusus Akun Portal Program IHI
                        </span>
                        <h2 class="text-lg font-extrabold text-slate-900">Masuk untuk Mengajukan Layanan</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Layanan pengajuan tiket <strong>CARE Melayani</strong> hanya tersedia bagi pengguna yang sudah memiliki akun terdaftar di <strong>program.instituthijauindonesia.or.id</strong>.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <a href="{{ route('sso.login') }}" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
                            Masuk dengan Akun Program (SSO)
                        </a>
                        <a href="https://program.instituthijauindonesia.or.id/register" target="_blank" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                            Daftar Akun di Portal Program
                        </a>
                    </div>
                </div>
                @endauth
            </div>

            <!-- Sidebar Info & FAQ -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900">Alur Penanganan Tiket CARE</h3>
                    <ol class="space-y-2.5 text-xs text-slate-600">
                        <li class="flex gap-2.5"><span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px] flex items-center justify-center shrink-0">1</span><span>Tiket dibuat dan otomatis mendapat nomor unik <strong>CARE-YYYY-XXXX</strong>.</span></li>
                        <li class="flex gap-2.5"><span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px] flex items-center justify-center shrink-0">2</span><span>Sistem meneruskan tiket ke unit terkait (Program, IT Support, atau Sekretariat).</span></li>
                        <li class="flex gap-2.5"><span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px] flex items-center justify-center shrink-0">3</span><span>Anda dapat memantau dan membalas melalui halaman Lacak Tiket, Email, atau WhatsApp.</span></li>
                        <li class="flex gap-2.5"><span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px] flex items-center justify-center shrink-0">4</span><span>Setelah ditandai selesai (Resolved), Anda dapat mengonfirmasi penutupan kasus &amp; memberi rating.</span></li>
                    </ol>
                </div>

                <div class="bg-slate-900 text-white rounded-3xl p-6 space-y-3">
                    <h3 class="text-sm font-extrabold text-emerald-400">Kontak Resmi Layanan</h3>
                    <div class="text-xs text-slate-300 space-y-1.5">
                        <div><strong>IT Support:</strong> itsupport@instituthijauindonesia.or.id</div>
                        <div><strong>Official DTI:</strong> dti@instituthijauindonesia.or.id</div>
                        <div><strong>WhatsApp CARE:</strong> +62 878-8964-5086</div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-200 py-5 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} Institut Hijau Indonesia &bull; CARE Centralized Assistance &amp; Response Ecosystem
    </footer>

    <script>
        function selectCareCategory(slug) {
            const select = document.getElementById('care-service-type');
            if (select) {
                select.value = slug;
            }
            document.getElementById('form-layanan')?.scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>
