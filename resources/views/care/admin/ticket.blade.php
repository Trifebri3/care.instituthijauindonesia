<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ticket->ticket_number }} — CARE Melayani Workspace</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/webp" href="/logo-care.webp">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#059669">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('care.admin.dashboard') }}" class="flex items-center gap-2.5 text-xs font-extrabold text-emerald-700">
                <img src="/logoihi.webp" alt="Institut Hijau Indonesia" class="h-7 w-auto object-contain">
                <img src="/logo-care.webp" alt="CARE Melayani" class="h-7 w-7 object-contain">
                <span>&larr; Kembali ke Service Inbox</span>
            </a>
            <span class="px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-extrabold uppercase">{{ str_replace('_', ' ', $ticket->status) }}</span>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Conversation & Omnichannel Reply -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <div class="border-b border-slate-100 pb-4">
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-black border border-emerald-200">{{ $ticket->ticket_number }} &bull; {{ strtoupper($ticket->source_platform) }}</span>
                        <h1 class="text-xl font-black text-slate-900 mt-2">{{ $ticket->subject }}</h1>
                    </div>

                    <div class="space-y-3">
                        @foreach($ticket->messages as $msg)
                            <div class="p-4 rounded-2xl border {{ $msg->sender_type === 'agent' ? 'bg-emerald-50/50 border-emerald-200 ml-8' : 'bg-slate-50 border-slate-200 mr-8' }}">
                                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 mb-1">
                                    <span>{{ $msg->sender_name }} &bull; {{ strtoupper($msg->channel) }}</span>
                                    <span>{{ $msg->created_at->format('d M Y H:i') }}</span>
                                </div>
                                <p class="text-xs text-slate-800 whitespace-pre-line">{{ $msg->body }}</p>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('care.admin.ticket.reply', $ticket->ticket_number) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-3">
                        @csrf
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-black text-slate-800">Balas Pengguna (Omnichannel)</label>
                            <select name="channel" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold">
                                <option value="web">Portal Web</option>
                                <option value="email" @selected(!empty($ticket->requester_email) && empty($ticket->requester_phone))>Kirim ke Email</option>
                                <option value="whatsapp" @selected(empty($ticket->requester_email) && !empty($ticket->requester_phone))>Kirim ke WhatsApp</option>
                                <option value="email_whatsapp" @selected(!empty($ticket->requester_email) && !empty($ticket->requester_phone))>Kirim ke Email &amp; WhatsApp</option>
                            </select>
                        </div>
                        <textarea name="body" rows="3" placeholder="Tulis balasan solusi untuk pengguna..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs" required></textarea>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Kirim Balasan</button>
                    </form>
                </div>

                <!-- Internal Staff Notes -->
                <div class="bg-white rounded-3xl border border-amber-200 p-6 space-y-3">
                    <h2 class="text-sm font-black text-amber-900">Catatan Internal Petugas (Tidak Terlihat Pengguna)</h2>
                    <div class="space-y-2">
                        @forelse($ticket->internalNotes as $note)
                            <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-100 text-xs">
                                <div class="font-bold text-amber-900">{{ $note->author?->name ?? 'Petugas' }} &bull; {{ $note->created_at->format('d M H:i') }}</div>
                                <div class="text-slate-700 mt-0.5">{{ $note->note }}</div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada catatan internal.</p>
                        @endforelse
                    </div>
                    <form action="{{ route('care.admin.ticket.notes', $ticket->ticket_number) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="note" placeholder="Tambah catatan koordinasi internal..." class="flex-1 px-3 py-2 rounded-xl border border-amber-200 text-xs" required>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold cursor-pointer">Simpan Note</button>
                    </form>
                </div>
            </div>

            <!-- Right: Metadata, Routing, Status & History -->
            <div class="space-y-6">
                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3 text-xs">
                    <h2 class="text-sm font-black text-slate-900">Identitas &amp; Konteks Platform</h2>
                    <div><span class="text-slate-400">Pengaju:</span> <strong>{{ $ticket->requester_name }}</strong></div>
                    <div><span class="text-slate-400">Email:</span> {{ $ticket->requester_email ?? '-' }}</div>
                    <div><span class="text-slate-400">WhatsApp:</span> {{ $ticket->requester_phone ?? '-' }}</div>
                    <div><span class="text-slate-400">Target SLA:</span> <strong class="{{ $ticket->isSlaBreached() ? 'text-rose-600' : '' }}">{{ optional($ticket->sla_due_at)->format('d M Y H:i') }}</strong></div>
                    @php
                        $ctxRaw = $ticket->context_json ?? [];
                        if (!empty($resolvedProgramName) && empty($ctxRaw['program_name'])) {
                            $ctxRaw['program_name'] = $resolvedProgramName;
                        }
                        $ctx = collect($ctxRaw)->reject(function ($val, $key) {
                            return is_null($val) || $val === '' || in_array($key, ['legacy_ref', 'submitted_via', 'program_id'], true);
                        });
                        $ctxLabels = [
                            'platform' => 'Platform Asal',
                            'type' => 'Tipe Laporan',
                            'program_name' => 'Program Terkait',
                            'sub_topic' => 'Sub-Topik',
                            'module' => 'Modul',
                            'evidence_link' => 'Tautan Bukti',
                            'legacy_complaint_id' => 'ID Referensi Asal',
                        ];
                    @endphp
                    @if($ctx->isNotEmpty())
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5 text-[11px]">
                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Detail Konteks</div>
                            @foreach($ctx as $k => $v)
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-slate-500 shrink-0">{{ $ctxLabels[$k] ?? ucwords(str_replace('_', ' ', $k)) }}:</span>
                                    @if($k === 'evidence_link' && is_string($v))
                                        <a href="{{ $v }}" target="_blank" class="font-bold text-emerald-700 hover:underline truncate max-w-[170px]">Buka Tautan</a>
                                    @else
                                        <span class="font-bold text-slate-800 text-right break-words">{{ is_array($v) ? implode(', ', $v) : $v }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                    <h2 class="text-sm font-black text-slate-900">Workflow, Unit &amp; Penugasan</h2>
                    <form action="{{ route('care.admin.ticket.update', $ticket->ticket_number) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Status Tiket</label>
                            <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                                @foreach(\App\Models\Ticket::STATUSES as $st)
                                    <option value="{{ $st }}" @selected($ticket->status === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Prioritas</label>
                            <select name="priority" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                                @foreach(\App\Models\Ticket::PRIORITIES as $pr)
                                    <option value="{{ $pr }}" @selected($ticket->priority === $pr)>{{ strtoupper($pr) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Unit / Departemen</label>
                            <select name="department_id" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected($ticket->department_id == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Petugas Penanggung Jawab</label>
                            <select name="assigned_to_user_id" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                                <option value="">-- Belum Ditugaskan --</option>
                                @foreach($agents as $ag)
                                    <option value="{{ $ag->id }}" @selected($ticket->assigned_to_user_id == $ag->id)>{{ $ag->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="text" name="status_note" placeholder="Catatan perubahan status..." class="w-full px-3 py-2 rounded-xl border border-slate-200">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">Simpan Perubahan</button>
                    </form>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-2.5">
                    <h2 class="text-sm font-black text-slate-900">Riwayat Status</h2>
                    <div class="space-y-2 text-[11px]">
                        @foreach($ticket->statusHistories as $hist)
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
                                <div class="font-bold text-slate-800">{{ strtoupper($hist->from_status ?? 'NEW') }} &rarr; {{ strtoupper($hist->to_status) }}</div>
                                <div class="text-slate-400">{{ $hist->created_at->format('d M H:i') }} {{ $hist->note ? '• ' . $hist->note : '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
