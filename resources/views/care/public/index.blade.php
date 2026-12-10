<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CARE — Pusat Layanan Terpadu Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('care.public.index') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center">C</div>
                <div>
                    <div class="text-sm font-black text-slate-900 leading-none">CARE IHI</div>
                    <div class="text-[10px] font-bold text-emerald-700">Centralized Assistance &amp; Response</div>
                </div>
            </a>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('care.public.track') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">Lacak Tiket</a>
                @auth
                    <a href="{{ route('care.public.my-tickets') }}" class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 hover:bg-emerald-100">Tiket Saya</a>
                @else
                    <a href="{{ route('sso.login') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Masuk SSO IHI</a>
                @endauth
                <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">Portal Petugas</a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-10 space-y-10">
        <div class="bg-gradient-to-br from-emerald-800 to-emerald-950 text-white rounded-3xl p-8 md:p-10 shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="max-w-2xl space-y-2">
                <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-[11px] font-extrabold uppercase tracking-wider">Every Request Matters. Every Service Connected.</span>
                <h1 class="text-2xl md:text-3xl font-black tracking-tight">Pusat Layanan, Konsultasi &amp; Bantuan Terpadu</h1>
                <p class="text-sm text-emerald-100/90">Ajukan konsultasi program, bantuan teknis E-Learning, perizinan, aspirasi, maupun kerja sama mitra dalam satu pintu layanan resmi.</p>
            </div>
            <form action="{{ route('care.public.track') }}" method="GET" class="bg-white/10 backdrop-blur p-3 rounded-2xl border border-white/20 flex gap-2 w-full md:w-80">
                <input type="text" name="ticket_number" placeholder="Masukkan No. Tiket (CARE-...)" class="flex-1 px-3 py-2 rounded-xl bg-white text-slate-900 text-xs font-bold" required>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs cursor-pointer">Lacak</button>
            </form>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                @foreach($errors->all() as $err) <div>- {{ $err }}</div> @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-5 space-y-3">
                <h2 class="text-base font-black text-slate-900">6 Kategori Layanan Resmi CARE</h2>
                <p class="text-xs text-slate-500">Pilih kategori sesuai kebutuhan Anda; tiket otomatis diarahkan ke unit terkait dengan target waktu penyelesaian (SLA).</p>
                <div class="space-y-2.5 pt-2">
                    @foreach($categories as $cat)
                        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-slate-900">{{ $cat->name }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">SLA {{ round($cat->sla_resolution_minutes / 60) }} Jam</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $cat->description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/80 p-6 md:p-8 shadow-xs">
                <h2 class="text-lg font-black text-slate-900">Ajukan Permintaan Layanan / Aduan</h2>
                <p class="text-xs text-slate-500 mb-5">Nomor tiket unik akan langsung dibuat dan dikirim ke email/WhatsApp Anda.</p>

                <form action="{{ route('care.public.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" name="requester_name" value="{{ old('requester_name', auth()->user()?->name) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Aktif *</label>
                            <input type="email" name="requester_email" value="{{ old('requester_email', auth()->user()?->email) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp (Notifikasi Status)</label>
                            <input type="text" name="requester_phone" value="{{ old('requester_phone', auth()->user()?->whatsapp_number) }}" placeholder="628..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Platform / Layanan Terkait *</label>
                            <select name="source" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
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
                            <select name="service_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sub-Topik Spesifik</label>
                            <select name="sub_topic" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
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
                            <select name="priority" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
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

                    <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm cursor-pointer">
                        Kirim Permintaan ke CARE
                    </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
