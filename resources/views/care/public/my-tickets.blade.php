<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiket Layanan Saya — CARE Melayani</title>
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
<body class="bg-[#f8faf9] text-slate-900 antialiased min-h-screen">
    <header class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-3 sm:px-4 h-16 flex items-center justify-between gap-2">
            <a href="{{ route('care.public.index') }}" class="flex items-center gap-2 min-w-0">
                <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 w-auto object-contain shrink-0">
                <span class="h-5 w-px bg-slate-200 shrink-0"></span>
                <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 object-contain shrink-0">
                <span class="text-xs sm:text-sm font-black text-emerald-700 whitespace-nowrap truncate">CARE Melayani</span>
            </a>
            <div class="flex items-center gap-2 text-xs shrink-0">
                <span class="hidden sm:inline font-bold text-slate-600">{{ $user->name }}</span>
                <button type="button" onclick="switchCareUserTab('form')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold whitespace-nowrap cursor-pointer transition">+ Ajukan Layanan</button>
                <form action="{{ route('care.admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold whitespace-nowrap cursor-pointer transition">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-3.5 sm:px-4 py-6 sm:py-8 space-y-6">
        @if(session('error'))
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
                @foreach($errors->all() as $err) <div>- {{ $err }}</div> @endforeach
            </div>
        @endif

        <!-- Menu Tab Khusus Layanan -->
        <div class="flex flex-wrap items-center gap-2 bg-white p-1.5 rounded-2xl border border-slate-200/80 shadow-2xs w-fit">
            <button type="button" id="tab-btn-history" onclick="switchCareUserTab('history')"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-emerald-600 text-white">
                Riwayat Tiket Saya ({{ $tickets->total() }})
            </button>
            <button type="button" id="tab-btn-form" onclick="switchCareUserTab('form')"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:bg-slate-50">
                Form Ajukan Layanan Baru
            </button>
        </div>

        <!-- Panel 1: Riwayat Tiket -->
        <div id="tab-panel-history" class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 space-y-4 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-black text-slate-900">Riwayat Permintaan Layanan &amp; Pengaduan Saya</h1>
                    <p class="text-xs text-slate-500">Pantau status penanganan dan balas petugas langsung dari detail tiket Anda.</p>
                </div>
                <button type="button" onclick="switchCareUserTab('form')" class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-extrabold hover:bg-emerald-100 cursor-pointer transition">
                    Buat Permintaan Baru &rarr;
                </button>
            </div>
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
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 pr-3 font-black text-emerald-700 whitespace-nowrap">{{ $t->ticket_number }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $t->subject }}</div>
                                    <div class="text-[11px] text-slate-400 uppercase">{{ $t->source_platform }}</div>
                                </td>
                                <td class="py-3 px-3">{{ $t->category?->name ?? '-' }}</td>
                                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $t->status) }}</span></td>
                                <td class="py-3 pl-3 whitespace-nowrap"><a href="{{ route('care.public.track', ['ticket_number' => $t->ticket_number]) }}" class="text-emerald-700 font-bold hover:underline">Lihat Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada tiket atas email {{ $user->email }}. Klik <strong>Form Ajukan Layanan Baru</strong> untuk membuat permintaan pertama Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $tickets->links() }}</div>
        </div>

        <!-- Panel 2: Menu Form Khusus Layanan -->
        <div id="tab-panel-form" class="hidden bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-8 space-y-6 shadow-2xs">
            <div class="border-b border-slate-100 pb-4">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider mb-1.5">
                    Form Khusus Layanan Terintegrasi
                </span>
                <h2 class="text-lg font-black text-slate-900">Ajukan Layanan, Konsultasi, atau Pengaduan Baru</h2>
                <p class="text-xs text-slate-500 mt-1">Pilih kategori layanan di bawah, lengkapi detailnya, dan tiket akan langsung diteruskan ke unit terkait.</p>
            </div>

            <!-- Pilihan Cepat Kategori -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                @foreach($categories as $cat)
                    <button type="button" onclick="selectMyCareCategory('{{ $cat->slug }}', this)"
                            class="my-cat-btn text-left p-3 rounded-2xl border border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition cursor-pointer">
                        <div class="text-xs font-extrabold text-slate-900">{{ $cat->name }}</div>
                        <div class="text-[10px] text-slate-500 mt-0.5">Target SLA {{ round($cat->sla_resolution_minutes / 60) }} Jam</div>
                    </button>
                @endforeach
            </div>

            <form action="{{ route('care.public.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="requester_name" value="{{ old('requester_name', $user->name) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Akun Program *</label>
                        <input type="email" name="requester_email" value="{{ old('requester_email', $user->email) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-slate-50" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp (Notifikasi Status)</label>
                        <input type="text" name="requester_phone" value="{{ old('requester_phone', $user->whatsapp_number) }}" placeholder="628..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Platform / Layanan Terkait *</label>
                        <select name="source" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                            <option value="program">Portal Program &amp; Pendaftaran</option>
                            <option value="elearning">E-Learning LMS &amp; Kelas</option>
                            <option value="forum">Green Forum</option>
                            <option value="alumni">Portal Alumni &amp; Sertifikat</option>
                            <option value="public">Layanan Umum / Lainnya</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Program Terkait (Pilih jika berkaitan dengan Program / Izin / E-Learning Program)</label>
                    <select name="program_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                        <option value="">-- Umum / Tidak Terkait Program Tertentu --</option>
                        @foreach($programs ?? [] as $prog)
                            <option value="{{ $prog->id }}" @selected(old('program_id') == $prog->id)>{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Layanan *</label>
                        <select id="my-care-service-type" name="service_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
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
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Cth: Kendala akses materi kelas E-Learning atau permohonan surat keterangan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Lengkap *</label>
                    <textarea name="description" rows="4" placeholder="Jelaskan kronologi, nama program/kelas, atau kebutuhan Anda secara detail..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required>{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Bukti / Dokumen / Screenshot (Opsional, maks 5MB)</label>
                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="switchCareUserTab('history')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm cursor-pointer transition">
                        Kirim Permintaan ke CARE
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        function switchCareUserTab(tab) {
            const historyPanel = document.getElementById('tab-panel-history');
            const formPanel = document.getElementById('tab-panel-form');
            const historyBtn = document.getElementById('tab-btn-history');
            const formBtn = document.getElementById('tab-btn-form');

            if (tab === 'form') {
                historyPanel.classList.add('hidden');
                formPanel.classList.remove('hidden');
                formBtn.classList.add('bg-emerald-600', 'text-white');
                formBtn.classList.remove('text-slate-600', 'hover:bg-slate-50');
                historyBtn.classList.remove('bg-emerald-600', 'text-white');
                historyBtn.classList.add('text-slate-600', 'hover:bg-slate-50');
            } else {
                formPanel.classList.add('hidden');
                historyPanel.classList.remove('hidden');
                historyBtn.classList.add('bg-emerald-600', 'text-white');
                historyBtn.classList.remove('text-slate-600', 'hover:bg-slate-50');
                formBtn.classList.remove('bg-emerald-600', 'text-white');
                formBtn.classList.add('text-slate-600', 'hover:bg-slate-50');
            }
        }

        function selectMyCareCategory(slug, btn) {
            const select = document.getElementById('my-care-service-type');
            if (select) select.value = slug;
            document.querySelectorAll('.my-cat-btn').forEach(el => {
                el.classList.remove('border-emerald-500', 'bg-emerald-50');
            });
            if (btn) btn.classList.add('border-emerald-500', 'bg-emerald-50');
        }

        @if($errors->any() || request('tab') === 'form')
            switchCareUserTab('form');
        @endif
    </script>
</body>
</html>
