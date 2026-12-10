<?php

namespace App\Services;

use App\Models\User;
use App\Models\WaChatLog;
use App\Models\WaDivision;
use App\Models\WaOperator;
use App\Models\WaQueueTicket;
use App\Models\WaSubdivision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppQueueService
{
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (! str_starts_with($digits, '62')) {
            return '62' . $digits;
        }
        return $digits;
    }

    public function handleInbound(string $rawPhone, string $rawMessage, ?string $senderName = null): array
    {
        $phone = self::normalizePhone($rawPhone);
        $message = trim($rawMessage);
        if ($phone === '' || $message === '') {
            return ['status' => 'ignored', 'reply' => null];
        }

        // 1. Cek apakah pengirim adalah Operator WhatsApp aktif (kecuali jika user mengetik MENU/RESET untuk tes sebagai user)
        $operator = WaOperator::with('division')
            ->where('phone', $phone)
            ->where('is_active', true)
            ->first();

        if ($operator && Str::upper($message) !== 'TEST USER') {
            $handled = $this->handleOperatorCommand($operator, $message);
            if ($handled !== null) {
                return $handled;
            }
        }

        // 2. Alur User (Antrian Layanan)
        $upper = Str::upper($message);
        $activeTicket = WaQueueTicket::with(['division', 'subdivision'])
            ->where('sender_phone', $phone)
            ->where('state', '!=', 'closed')
            ->latest('id')
            ->first();

        if (in_array($upper, ['BATAL', 'RESET'], true) && $activeTicket && ! in_array($activeTicket->state, ['queued', 'serving'], true)) {
            $activeTicket->update([
                'state' => 'closed',
                'closing_comment' => 'Dibatalkan oleh pengguna sebelum masuk antrian.',
                'closed_at' => now(),
            ]);
            $activeTicket = null;
        }

        if (! $activeTicket) {
            $ticket = $this->createNewSession($phone, $senderName);
            $this->logMessage($ticket, 'user', $phone, $senderName ?: $phone, $message);
            $reply = $this->buildDivisionMenuMessage($senderName);
            $this->logAndSendBot($ticket, $reply);

            return ['status' => 'menu_division', 'ticket' => $ticket->fresh('logs'), 'reply' => $reply];
        }

        if ($activeTicket->state === 'menu_division' && in_array($upper, ['HALO', 'HALLO', 'HI', 'HAI', 'MENU', 'MULAI', 'START', 'P'], true)) {
            $this->logMessage($activeTicket, 'user', $phone, $senderName ?: $phone, $message);
            $reply = $this->buildDivisionMenuMessage($senderName);
            $this->logAndSendBot($activeTicket, $reply);
            return ['status' => 'menu_division', 'ticket' => $activeTicket->fresh('logs'), 'reply' => $reply];
        }

        $this->logMessage($activeTicket, 'user', $phone, $senderName ?: ($activeTicket->verified_name ?: $phone), $message);
        $activeTicket->update(['last_message_at' => now()]);

        return match ($activeTicket->state) {
            'menu_division' => $this->processDivisionSelection($activeTicket, $message),
            'menu_subdivision' => $this->processSubdivisionSelection($activeTicket, $message),
            'verify_identity' => $this->processIdentityVerification($activeTicket, $message),
            'waiting_question' => $this->processQuestionAndEnqueue($activeTicket, $message),
            'queued' => $this->handleQueuedFollowUp($activeTicket),
            'serving' => $this->relayUserMessageToOperator($activeTicket, $message),
            default => ['status' => 'ok', 'ticket' => $activeTicket, 'reply' => null],
        };
    }

    private function handleOperatorCommand(WaOperator $operator, string $message): ?array
    {
        $upper = Str::upper($message);

        if ($upper === '#NEXT' || $upper === 'NEXT') {
            $next = WaQueueTicket::where('wa_division_id', $operator->wa_division_id)
                ->when($operator->wa_subdivision_id, fn ($q) => $q->where('wa_subdivision_id', $operator->wa_subdivision_id))
                ->where('state', 'queued')
                ->orderBy('queue_date')
                ->orderBy('queue_number')
                ->orderBy('id')
                ->first();

            if (! $next) {
                $msg = "Tidak ada antrian menunggu di divisi *{$operator->division?->name}*.";
                $this->dispatchWhatsApp($operator->phone, $msg);
                return ['status' => 'operator_empty_queue', 'reply' => $msg];
            }

            $this->serveTicket($next, $operator, $operator->name);
            $opInfo = "*SEDANG MELAYANI*\nTiket: *{$next->ticket_number}* (Antrian #{$next->queue_number})\n"
                . "Pengguna: *" . ($next->verified_name ?: $next->sender_name ?: $next->sender_phone) . "*\n"
                . ($next->verified_nip ? "NIP: {$next->verified_nip}\n" : '')
                . "Pertanyaan: {$next->initial_question}\n\n"
                . "Balas langsung chat ini untuk menjawab pengguna, atau ketik *#SELESAI <komentar akhir>* untuk menutup layanan.";
            $this->dispatchWhatsApp($operator->phone, $opInfo);

            return ['status' => 'operator_serving_next', 'ticket' => $next->fresh(), 'reply' => $opInfo];
        }

        $servingTicket = WaQueueTicket::where('assigned_operator_id', $operator->id)
            ->where('state', 'serving')
            ->latest('started_serving_at')
            ->first();

        if (! $servingTicket) {
            $queuedTicket = WaQueueTicket::where('wa_division_id', $operator->wa_division_id)
                ->when($operator->wa_subdivision_id, fn ($q) => $q->where('wa_subdivision_id', $operator->wa_subdivision_id))
                ->where('state', 'queued')
                ->orderBy('queue_date')
                ->orderBy('queue_number')
                ->orderBy('id')
                ->first();

            if ($queuedTicket) {
                $this->serveTicket($queuedTicket, $operator, $operator->name);
                $servingTicket = $queuedTicket->fresh();
            }
        }

        if (str_starts_with($upper, '#SELESAI') || str_starts_with($upper, 'SELESAI ')) {
            if (! $servingTicket) {
                $msg = "Saat ini tidak ada antrian aktif di divisi *{$operator->division?->name}*.";
                $this->dispatchWhatsApp($operator->phone, $msg);
                return ['status' => 'operator_no_active', 'reply' => $msg];
            }

            $comment = trim((string) preg_replace('/^#?SELESAI\b/i', '', $message));
            if ($comment === '') {
                $msg = 'Komentar akhir wajib diisi saat menyelesaikan layanan. Contoh: *#SELESAI Kendala password sudah direset dan akun aktif.*';
                $this->dispatchWhatsApp($operator->phone, $msg);
                return ['status' => 'operator_missing_comment', 'reply' => $msg];
            }

            $this->closeTicket($servingTicket, $comment, $operator->name);
            $confirm = "Tiket *{$servingTicket->ticket_number}* selesai & ditutup. Ketik *#NEXT* untuk memanggil antrian berikutnya.";
            $this->dispatchWhatsApp($operator->phone, $confirm);

            return ['status' => 'operator_closed', 'ticket' => $servingTicket->fresh(), 'reply' => $confirm];
        }

        if ($servingTicket) {
            $replyText = trim((string) preg_replace('/^#BALAS\b/i', '', $message));
            if ($replyText !== '') {
                $this->replyFromDashboard($servingTicket, $replyText, $operator->name);
                $userLabel = $servingTicket->verified_name ?: $servingTicket->sender_name ?: $servingTicket->sender_phone;
                $this->dispatchWhatsApp(
                    $operator->phone,
                    "Terkirim ke *{$servingTicket->ticket_number}* ({$userLabel}).\nBalas lagi untuk lanjut chat, atau ketik *#SELESAI <komentar akhir>* jika selesai."
                );
                return ['status' => 'operator_replied', 'ticket' => $servingTicket->fresh(), 'reply' => $replyText];
            }
        }

        $idleMsg = "Anda terdaftar sebagai *Operator ({$operator->division?->name})*. Saat ini belum ada antrian menunggu.\n_Jika ingin simulasi sebagai pengguna, ketik *TEST USER*._";
        $this->dispatchWhatsApp($operator->phone, $idleMsg);
        return ['status' => 'operator_idle', 'reply' => $idleMsg];
    }

    private function createNewSession(string $phone, ?string $senderName): WaQueueTicket
    {
        $year = now()->format('Y');
        $seq = (WaQueueTicket::max('id') ?? 0) + 1;
        $ticketNumber = sprintf('WA-%s-%04d', $year, $seq);

        return WaQueueTicket::create([
            'ticket_number' => $ticketNumber,
            'sender_phone' => $phone,
            'sender_name' => $senderName,
            'state' => 'menu_division',
            'last_message_at' => now(),
        ]);
    }

    public static function getOperationalHours(): array
    {
        return \Illuminate\Support\Facades\Cache::get('wa_operational_hours', [
            'enabled' => true,
            'start' => '08:00',
            'end' => '16:00',
        ]);
    }

    public static function isWithinOperationalHours(?\Carbon\CarbonInterface $now = null): bool
    {
        $cfg = self::getOperationalHours();
        if (empty($cfg['enabled'])) {
            return true;
        }
        $nowWib = ($now ?? now())->timezone('Asia/Jakarta');
        $current = $nowWib->format('H:i');
        $start = $cfg['start'] ?? '08:00';
        $end = $cfg['end'] ?? '16:00';

        return $current >= $start && $current <= $end;
    }

    private function buildDivisionMenuMessage(?string $senderName = null): string
    {
        $divisions = WaDivision::withCount(['operators' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sapaan = $senderName ? "Halo Kak *{$senderName}*!" : "Halo!";
        $hours = self::getOperationalHours();
        $isOpen = self::isWithinOperationalHours();

        $hoursNotice = '';
        if (! $isOpen) {
            $hoursNotice = "\n_Catatan: Saat ini di luar jam operasional (*{$hours['start']} - {$hours['end']} WIB*). Anda tetap bisa mengambil antrian, namun respons operator bergantung pada ketersediaan operator di luar jam kerja._\n";
        }

        if ($divisions->isEmpty()) {
            return "{$sapaan} Selamat datang di layanan resmi *CARE Institut Hijau Indonesia*.{$hoursNotice}\nSaat ini belum ada divisi layanan WhatsApp yang aktif. Silakan hubungi kami kembali nanti.";
        }

        $lines = [
            "{$sapaan} Selamat datang di layanan resmi *CARE Institut Hijau Indonesia*.",
            trim($hoursNotice) !== '' ? trim($hoursNotice) : "Jam Operasional: *{$hours['start']} - {$hours['end']} WIB*.",
            "Silakan pilih layanan dengan membalas *ANGKA* berikut:",
            "",
        ];
        foreach ($divisions as $idx => $div) {
            $num = $idx + 1;
            $desc = $div->description ? " — {$div->description}" : '';
            $lines[] = "*{$num}.* {$div->name}{$desc}";
        }
        $lines[] = "";
        $lines[] = "Balas dengan *ANGKA saja* sesuai kebutuhan Anda (contoh: *1*).";

        return implode("\n", $lines);
    }

    private function processDivisionSelection(WaQueueTicket $ticket, string $message): array
    {
        $divisions = WaDivision::with(['subdivisions' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $index = is_numeric($message) ? ((int) $message - 1) : -1;
        $selected = $divisions->get($index);

        if (! $selected) {
            $reply = "Pilihan tidak dikenali. Mohon balas dengan *angka* dari daftar layanan di atas (contoh: *1*).";
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'invalid_division', 'ticket' => $ticket, 'reply' => $reply];
        }

        $ticket->update(['wa_division_id' => $selected->id]);

        if ($selected->subdivisions->isNotEmpty()) {
            $ticket->update(['state' => 'menu_subdivision']);
            $lines = ["Anda memilih layanan *{$selected->name}*.", "Silakan pilih *bidang* yang dituju (balas angka):", ""];
            foreach ($selected->subdivisions->values() as $idx => $sub) {
                $lines[] = "*" . ($idx + 1) . ".* {$sub->name}" . ($sub->description ? " — {$sub->description}" : '');
            }
            $reply = implode("\n", $lines);
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'menu_subdivision', 'ticket' => $ticket->fresh(), 'reply' => $reply];
        }

        return $this->advanceToVerificationOrQuestion($ticket, $selected);
    }

    private function processSubdivisionSelection(WaQueueTicket $ticket, string $message): array
    {
        $division = $ticket->division;
        $subdivisions = $division
            ? $division->subdivisions()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->values()
            : collect();

        $index = is_numeric($message) ? ((int) $message - 1) : -1;
        $selected = $subdivisions->get($index);

        if (! $selected) {
            $reply = "Pilihan bidang tidak dikenali. Mohon balas dengan *angka* bidang (contoh: *1*).";
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'invalid_subdivision', 'ticket' => $ticket, 'reply' => $reply];
        }

        $ticket->update(['wa_subdivision_id' => $selected->id]);

        return $this->advanceToVerificationOrQuestion($ticket, $division);
    }

    private function advanceToVerificationOrQuestion(WaQueueTicket $ticket, WaDivision $division): array
    {
        if ($division->requires_identity_verification) {
            $ticket->update(['state' => 'verify_identity']);
            $reply = "Untuk verifikasi akun Anda pada layanan *{$division->name}*, silakan ketik salah satu data berikut:\n"
                . "• *Nomor Induk Program (NIP)*, atau\n"
                . "• *Email* yang terdaftar di Portal Program, atau\n"
                . "• *Nama Lengkap*\n\n"
                . "_Jika Anda masyarakat umum / belum punya akun, ketik *LEWATI*._";
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'verify_identity', 'ticket' => $ticket->fresh(), 'reply' => $reply];
        }

        $ticket->update(['state' => 'waiting_question']);
        $reply = "Silakan tuliskan pertanyaan, kendala, atau keperluan Anda secara singkat dan jelas.";
        $this->logAndSendBot($ticket, $reply);
        return ['status' => 'waiting_question', 'ticket' => $ticket->fresh(), 'reply' => $reply];
    }

    private function processIdentityVerification(WaQueueTicket $ticket, string $message): array
    {
        if (Str::upper($message) === 'LEWATI') {
            $ticket->update(['state' => 'waiting_question']);
            $reply = "Baik, Anda melanjutkan sebagai *Tamu / Umum*.\nSilakan tuliskan pertanyaan atau keperluan Anda sekarang.";
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'waiting_question', 'ticket' => $ticket->fresh(), 'reply' => $reply];
        }

        $found = $this->lookupAccountFromPortalOrLocal($message);
        if (! $found) {
            $reply = "Data *\"{$message}\"* belum ditemukan di sistem Portal Program.\n"
                . "Silakan ketik ulang *Email / NIP / Nama* yang terdaftar, atau ketik *LEWATI* untuk melanjutkan tanpa verifikasi.";
            $this->logAndSendBot($ticket, $reply);
            return ['status' => 'verify_retry', 'ticket' => $ticket->fresh(), 'reply' => $reply];
        }

        $ticket->update([
            'verified_user_id' => $found['user_id'],
            'verified_name' => $found['name'],
            'verified_email' => $found['email'],
            'verified_nip' => $found['nip'],
            'state' => 'waiting_question',
        ]);

        $nipInfo = $found['nip'] ? "\nNIP: *{$found['nip']}*" : '';
        $reply = "Akun terverifikasi!\nNama: *{$found['name']}*\nEmail: {$found['email']}{$nipInfo}\n\n"
            . "Sekarang silakan tuliskan pertanyaan atau kendala Anda secara singkat dan jelas.";
        $this->logAndSendBot($ticket, $reply);

        return ['status' => 'waiting_question', 'ticket' => $ticket->fresh(), 'reply' => $reply];
    }

    private function processQuestionAndEnqueue(WaQueueTicket $ticket, string $message): array
    {
        $today = now()->toDateString();
        $nextQueue = (int) WaQueueTicket::where('wa_division_id', $ticket->wa_division_id)
            ->whereDate('queue_date', $today)
            ->max('queue_number') + 1;

        $waitingAhead = WaQueueTicket::where('wa_division_id', $ticket->wa_division_id)
            ->where('state', 'queued')
            ->count();

        $ticket->update([
            'initial_question' => $message,
            'queue_number' => $nextQueue,
            'queue_date' => $today,
            'state' => 'queued',
            'last_message_at' => now(),
        ]);

        $divName = $ticket->division?->name ?? 'Layanan CARE';
        $subName = $ticket->subdivision ? " ({$ticket->subdivision->name})" : '';
        $hours = self::getOperationalHours();
        $outOfHoursNote = self::isWithinOperationalHours()
            ? "Mohon tunggu sebentar. Operator kami akan segera memanggil antrian Anda melalui WhatsApp ini."
            : "Saat ini di luar jam operasional (*{$hours['start']} - {$hours['end']} WIB*). Antrian Anda tetap tercatat — balasan di luar jam kerja tergantung ketersediaan operator, atau akan diproses pada jam operasional berikutnya.";

        $reply = "Tiket antrian Anda berhasil dibuat!\n\n"
            . "No. Tiket: *{$ticket->ticket_number}*\n"
            . "Nomor Antrian: *#{$nextQueue}*\n"
            . "Divisi: *{$divName}{$subName}*\n"
            . "Posisi Menunggu: " . ($waitingAhead + 1) . "\n\n"
            . $outOfHoursNote;
        $this->logAndSendBot($ticket, $reply);

        // Beri tahu seluruh operator divisi terkait
        $operators = WaOperator::where('wa_division_id', $ticket->wa_division_id)
            ->where('is_active', true)
            ->when($ticket->wa_subdivision_id, fn ($q) => $q->where(function ($sub) use ($ticket) {
                $sub->whereNull('wa_subdivision_id')->orWhere('wa_subdivision_id', $ticket->wa_subdivision_id);
            }))
            ->get();

        $userLabel = $ticket->verified_name ?: $ticket->sender_name ?: $ticket->sender_phone;
        foreach ($operators as $op) {
            $notif = "*ANTRIAN BARU CARE ({$divName})*\n"
                . "Tiket: *{$ticket->ticket_number}* (Antrian #{$nextQueue})\n"
                . "Pengguna: *{$userLabel}*" . ($ticket->verified_nip ? " (NIP: {$ticket->verified_nip})" : '') . "\n"
                . "Pertanyaan: {$message}\n\n"
                . "Ketik *#NEXT* untuk melayani antrian berikutnya.";
            $this->dispatchWhatsApp($op->phone, $notif);
        }

        return ['status' => 'queued', 'ticket' => $ticket->fresh(), 'reply' => $reply];
    }

    private function handleQueuedFollowUp(WaQueueTicket $ticket): array
    {
        $ahead = WaQueueTicket::where('wa_division_id', $ticket->wa_division_id)
            ->where('state', 'queued')
            ->where('id', '<', $ticket->id)
            ->count();

        $reply = "Pesan Anda telah dicatat pada tiket *{$ticket->ticket_number}* (Antrian *#{$ticket->queue_number}*).\n"
            . "Saat ini ada *{$ahead}* antrian di depan Anda. Mohon tunggu sebentar ya.";
        $this->logAndSendBot($ticket, $reply);

        return ['status' => 'queued', 'ticket' => $ticket->fresh(), 'reply' => $reply];
    }

    private function relayUserMessageToOperator(WaQueueTicket $ticket, string $message): array
    {
        if ($ticket->assigned_operator_phone) {
            $userLabel = $ticket->verified_name ?: $ticket->sender_name ?: $ticket->sender_phone;
            $forward = "*[{$ticket->ticket_number}] {$userLabel}:*\n{$message}";
            $this->dispatchWhatsApp($ticket->assigned_operator_phone, $forward);
        }

        return ['status' => 'relayed_to_operator', 'ticket' => $ticket->fresh(), 'reply' => null];
    }

    public function serveTicket(WaQueueTicket $ticket, ?WaOperator $operator = null, ?string $operatorName = null): void
    {
        $opName = $operator?->name ?? $operatorName ?? 'Operator CARE';
        $ticket->update([
            'state' => 'serving',
            'assigned_operator_id' => $operator?->id,
            'assigned_operator_name' => $opName,
            'assigned_operator_phone' => $operator?->phone,
            'started_serving_at' => now(),
            'last_message_at' => now(),
        ]);

        $msg = "*SEDANG MELAYANI*\nTiket Anda *{$ticket->ticket_number}* (Antrian *#{$ticket->queue_number}*) kini sedang dilayani oleh *{$opName}*.\nSilakan sampaikan detail tambahan bila ada.";
        $this->logMessage($ticket, 'system', null, 'Sistem Antrian', "Mulai dilayani oleh {$opName}");
        $this->logAndSendBot($ticket, $msg);
    }

    public function replyFromDashboard(WaQueueTicket $ticket, string $message, string $operatorName): void
    {
        $this->logMessage($ticket, 'operator', $ticket->assigned_operator_phone, $operatorName, $message);
        $ticket->update(['last_message_at' => now()]);
        $this->dispatchWhatsApp($ticket->sender_phone, "*[{$operatorName} - CARE IHI]:*\n{$message}");
    }

    public function closeTicket(WaQueueTicket $ticket, string $closingComment, string $closedByName): void
    {
        $ticket->update([
            'state' => 'closed',
            'closing_comment' => $closingComment,
            'closed_at' => now(),
            'last_message_at' => now(),
        ]);

        $this->logMessage($ticket, 'system', null, $closedByName, "Layanan selesai. Komentar akhir: {$closingComment}");
        $msg = "Layanan untuk tiket *{$ticket->ticket_number}* telah *SELESAI*.\n\n"
            . "*Catatan Penyelesaian:*\n{$closingComment}\n\n"
            . "Terima kasih telah menghubungi *CARE Institut Hijau Indonesia*. Ketik *Halo* kapan saja jika membutuhkan bantuan kembali.";
        $this->logAndSendBot($ticket, $msg);
    }

    private function lookupAccountFromPortalOrLocal(string $query): ?array
    {
        $clean = trim($query);
        if ($clean === '') {
            return null;
        }

        // 1. Cek via HTTP API Portal Program (utama, tidak bergantung akses DB lintas server)
        if (! app()->runningUnitTests()) {
            try {
                $portalUrl = rtrim((string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id'), '/');
                $headers = array_filter([
                    'X-CARE-CLIENT-KEY' => config('services.elearning.client_key'),
                    'X-LMS-API-KEY' => config('services.portal.api_key'),
                    'Accept' => 'application/json',
                ]);
                $resp = Http::timeout(5)->withHeaders($headers)->get($portalUrl . '/api/care/lookup-user', [
                    'q' => $clean,
                ]);
                if ($resp->successful() && $resp->json('success') && is_array($resp->json('data'))) {
                    $d = $resp->json('data');
                    return [
                        'user_id' => $d['user_id'] ?? null,
                        'name' => $d['name'] ?? $clean,
                        'email' => $d['email'] ?? null,
                        'nip' => $d['nip'] ?? null,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('CARE Portal lookup-user API error: ' . $e->getMessage());
            }
        }

        // 2. Fallback: koneksi portal_mysql jika tersedia
        try {
            $portalDb = DB::connection('portal_mysql');
            $user = $portalDb->table('users')
                ->where('email', $clean)
                ->orWhere('name', 'like', "%{$clean}%")
                ->first();

            if (! $user) {
                $reg = $portalDb->table('registrations')
                    ->where('final_id_number', $clean)
                    ->first();
                if ($reg) {
                    $user = $portalDb->table('users')->where('id', $reg->user_id)->first();
                }
            }

            if ($user) {
                $nip = $portalDb->table('registrations')
                    ->where('user_id', $user->id)
                    ->whereNotNull('final_id_number')
                    ->value('final_id_number');

                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'nip' => $nip,
                ];
            }
        } catch (\Throwable $e) {
            // Fallback ke tabel users lokal CARE (termasuk saat unit test)
        }

        $localUser = User::where('email', $clean)
            ->orWhere('name', 'like', "%{$clean}%")
            ->first();

        if ($localUser) {
            return [
                'user_id' => $localUser->id,
                'name' => $localUser->name,
                'email' => $localUser->email,
                'nip' => null,
            ];
        }

        return null;
    }

    private function logAndSendBot(WaQueueTicket $ticket, string $message): void
    {
        $this->logMessage($ticket, 'bot', null, 'CARE WhatsApp Bot', $message);
        $this->dispatchWhatsApp($ticket->sender_phone, $message);
    }

    private function logMessage(WaQueueTicket $ticket, string $type, ?string $phone, ?string $name, string $message): void
    {
        WaChatLog::create([
            'wa_queue_ticket_id' => $ticket->id,
            'sender_type' => $type,
            'sender_phone' => $phone,
            'sender_name' => $name,
            'message' => $message,
        ]);
    }

    public function dispatchWhatsApp(string $phone, string $message): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $token = trim((string) config('services.fonnte.token', ''));
        if ($token === '' || $phone === '') {
            \Illuminate\Support\Facades\Cache::put('wa_last_dispatch', [
                'at' => now()->format('d M Y H:i:s'),
                'phone' => $phone,
                'ok' => false,
                'detail' => $token === '' ? 'FONNTE_TOKEN kosong di .env server!' : 'Nomor tujuan kosong.',
            ], now()->addDays(7));
            Log::warning('CARE WhatsApp Queue dispatch skipped: FONNTE_TOKEN empty or target empty.');
            return;
        }
        try {
            $resp = Http::timeout(6)
                ->withHeaders(['Authorization' => $token])
                ->post((string) config('services.fonnte.endpoint', 'https://api.fonnte.com/send'), [
                    'target' => $phone,
                    'message' => $message,
                ]);

            \Illuminate\Support\Facades\Cache::put('wa_last_dispatch', [
                'at' => now()->format('d M Y H:i:s'),
                'phone' => $phone,
                'ok' => $resp->successful() && ($resp->json('status') !== false),
                'detail' => 'HTTP ' . $resp->status() . ': ' . Str::limit($resp->body(), 180),
            ], now()->addDays(7));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Cache::put('wa_last_dispatch', [
                'at' => now()->format('d M Y H:i:s'),
                'phone' => $phone,
                'ok' => false,
                'detail' => $e->getMessage(),
            ], now()->addDays(7));
            Log::warning('CARE WhatsApp Queue dispatch error: ' . $e->getMessage());
        }
    }
}
