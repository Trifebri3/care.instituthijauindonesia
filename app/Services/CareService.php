<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\CareAuditLog;
use App\Models\CareNotification;
use App\Models\Department;
use App\Models\ExternalUser;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Models\TicketMessage;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CareService
{
    public function ensureDefaults(): void
    {
        if (Department::count() === 0) {
            $dti = Department::create([
                'name' => 'DTI & Technical Support',
                'code' => 'DTI',
                'description' => 'Penanganan kendala teknis, login, error LMS/Portal, dan integrasi API.',
            ]);
            $prog = Department::create([
                'name' => 'Pengelola Program & Akademik',
                'code' => 'PROGRAM',
                'description' => 'Konsultasi program, pendaftaran, kurikulum E-Learning, dan piagam.',
            ]);
            $sek = Department::create([
                'name' => 'Sekretariat & Kemitraan',
                'code' => 'SEKRETARIAT',
                'description' => 'Permohonan surat, perizinan, aspirasi, informasi umum, dan kerja sama.',
            ]);

            $categories = [
                ['slug' => 'consultation', 'name' => 'Konsultasi', 'description' => 'Pertanyaan program, konsultasi teknis, dan pendampingan.', 'default_department_id' => $prog->id, 'default_priority' => 'normal', 'sla_first_response_minutes' => 120, 'sla_resolution_minutes' => 1440],
                ['slug' => 'complaint', 'name' => 'Aduan & Pengaduan', 'description' => 'Keluhan pelayanan, kendala program, atau pelaporan masalah.', 'default_department_id' => $prog->id, 'default_priority' => 'high', 'sla_first_response_minutes' => 60, 'sla_resolution_minutes' => 720],
                ['slug' => 'technical_support', 'name' => 'Technical Support', 'description' => 'Gangguan sistem, gagal login, error aplikasi, dan akses akun.', 'default_department_id' => $dti->id, 'default_priority' => 'high', 'sla_first_response_minutes' => 45, 'sla_resolution_minutes' => 480],
                ['slug' => 'permission_request', 'name' => 'Permohonan & Perizinan', 'description' => 'Permintaan surat, persetujuan kegiatan, dan administrasi.', 'default_department_id' => $sek->id, 'default_priority' => 'normal', 'sla_first_response_minutes' => 180, 'sla_resolution_minutes' => 2880],
                ['slug' => 'suggestion', 'name' => 'Aspirasi & Saran', 'description' => 'Ide, masukan, dan rekomendasi pengembangan institusi.', 'default_department_id' => $sek->id, 'default_priority' => 'low', 'sla_first_response_minutes' => 240, 'sla_resolution_minutes' => 4320],
                ['slug' => 'partnership', 'name' => 'General & Partnership Service', 'description' => 'Informasi umum, kerja sama, kemitraan, dan kunjungan publik.', 'default_department_id' => $sek->id, 'default_priority' => 'normal', 'sla_first_response_minutes' => 180, 'sla_resolution_minutes' => 2880],
            ];

            foreach ($categories as $cat) {
                ServiceCategory::create($cat);
            }
        }

        if (ApiClient::count() === 0) {
            $defaultKey = (string) config('services.elearning.client_key', 'ihi-care-integration-key');
            foreach ([
                ['name' => 'E-Learning LMS', 'platform_slug' => 'elearning'],
                ['name' => 'Portal Program IHI', 'platform_slug' => 'program'],
                ['name' => 'Green Forum', 'platform_slug' => 'forum'],
                ['name' => 'Alumni Portal', 'platform_slug' => 'alumni'],
            ] as $client) {
                ApiClient::create([
                    'name' => $client['name'],
                    'platform_slug' => $client['platform_slug'],
                    'api_key_hash' => hash('sha256', $defaultKey),
                    'api_key_prefix' => substr($defaultKey, 0, 8),
                    'is_active' => true,
                ]);
            }
        }
    }

    public function createTicket(array $data, ?ApiClient $client = null, ?int $actorId = null): array
    {
        $this->ensureDefaults();

        $sourcePlatform = $data['source'] ?? $client?->platform_slug ?? 'public';
        $reqName = $data['user']['name'] ?? $data['requester_name'] ?? 'Pengguna';
        $reqEmail = $data['user']['email'] ?? $data['requester_email'] ?? null;
        $reqPhone = $data['user']['phone'] ?? $data['requester_phone'] ?? null;
        if (empty($reqPhone) && !empty($reqEmail) && !app()->runningUnitTests()) {
            $waMap = self::lookupProgramWhatsappMap([$reqEmail]);
            $reqPhone = $waMap[Str::lower(trim((string) $reqEmail))] ?? null;
        }
        $subject = trim((string) ($data['subject'] ?? 'Permintaan Layanan CARE'));
        $description = trim((string) ($data['description'] ?? ''));

        $dedupHash = hash('sha256', Str::lower($sourcePlatform . '|' . ($reqEmail ?? $reqPhone ?? $reqName) . '|' . $subject));
        $duplicate = Ticket::where('dedup_hash', $dedupHash)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->whereNotIn('status', ['closed', 'resolved'])
            ->first();

        if ($duplicate) {
            return ['ticket' => $duplicate, 'deduplicated' => true];
        }

        $categorySlug = $data['service_type'] ?? $data['category'] ?? 'consultation';
        $category = ServiceCategory::where('slug', $categorySlug)->first()
            ?? ServiceCategory::where('id', is_numeric($categorySlug) ? (int) $categorySlug : 0)->first()
            ?? ServiceCategory::first();

        $priority = $data['priority'] ?? $category?->default_priority ?? 'normal';
        $departmentId = $data['department_id'] ?? $category?->default_department_id;
        if (empty($data['department_id']) && !empty($data['context']['program_id']) && $categorySlug !== 'technical_support') {
            $programDeptId = Department::where('code', 'PROGRAM')->value('id');
            if ($programDeptId) {
                $departmentId = $programDeptId;
            }
        }
        $slaMinutes = $category?->sla_resolution_minutes ?? 1440;

        $ticket = DB::transaction(function () use (
            $data, $client, $sourcePlatform, $reqName, $reqEmail, $reqPhone,
            $subject, $description, $category, $departmentId, $priority, $slaMinutes, $dedupHash, $actorId
        ) {
            $extUserId = null;
            if (!empty($data['user']['external_id'])) {
                $ext = ExternalUser::updateOrCreate(
                    [
                        'platform_slug' => $sourcePlatform,
                        'external_id' => (string) $data['user']['external_id'],
                    ],
                    [
                        'name' => $reqName,
                        'email' => $reqEmail,
                        'phone' => $reqPhone,
                        'metadata' => $data['user']['metadata'] ?? null,
                    ]
                );
                $extUserId = $ext->id;
            }

            $nextSeq = (Ticket::max('id') ?? 0) + 1;
            $ticketNumber = sprintf('CARE-%s-%04d', now()->format('Y'), $nextSeq);

            $ticket = Ticket::create([
                'ticket_number' => $ticketNumber,
                'source_platform' => $sourcePlatform,
                'api_client_id' => $client?->id,
                'external_user_id' => $extUserId,
                'requester_name' => $reqName,
                'requester_email' => $reqEmail,
                'requester_phone' => $reqPhone,
                'service_category_id' => $category?->id,
                'department_id' => $departmentId,
                'subject' => $subject,
                'description' => $description,
                'context_json' => $data['context'] ?? null,
                'priority' => $priority,
                'status' => 'new',
                'sla_due_at' => now()->addMinutes($slaMinutes),
                'dedup_hash' => $dedupHash,
            ]);

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_type' => 'user',
                'sender_name' => $reqName,
                'channel' => $client ? 'api' : ($data['channel'] ?? 'web'),
                'body' => $description,
                'is_public' => true,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => 'new',
                'changed_by_user_id' => $actorId,
                'note' => 'Tiket dibuat dari ' . strtoupper($sourcePlatform),
                'created_at' => now(),
            ]);

            CareAuditLog::create([
                'actor_id' => $actorId,
                'action' => 'ticket.created',
                'target_type' => 'ticket',
                'target_id' => $ticket->id,
                'details_json' => ['ticket_number' => $ticketNumber, 'source' => $sourcePlatform],
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);

            return $ticket;
        });

        $this->notifyTicketCreated($ticket);

        return ['ticket' => $ticket, 'deduplicated' => false];
    }

    public function transitionStatus(Ticket $ticket, string $toStatus, ?int $actorId = null, ?string $note = null): Ticket
    {
        $fromStatus = $ticket->status;
        if ($fromStatus === $toStatus) {
            return $ticket;
        }

        $updates = ['status' => $toStatus];
        if ($toStatus === 'resolved') {
            $updates['resolved_at'] = now();
        } elseif ($toStatus === 'closed') {
            $updates['closed_at'] = now();
        }

        $ticket->update($updates);

        TicketStatusHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by_user_id' => $actorId,
            'note' => $note,
            'created_at' => now(),
        ]);

        CareAuditLog::create([
            'actor_id' => $actorId,
            'action' => 'ticket.status_changed',
            'target_type' => 'ticket',
            'target_id' => $ticket->id,
            'details_json' => ['from' => $fromStatus, 'to' => $toStatus, 'note' => $note],
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);

        return $ticket->fresh();
    }

    public function sendReply(Ticket $ticket, string $body, string $channel = 'web', ?int $agentId = null, ?string $agentName = null): TicketMessage
    {
        $msg = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_type' => 'agent',
            'sender_name' => $agentName ?? 'Petugas CARE',
            'sender_id' => $agentId,
            'channel' => $channel,
            'body' => $body,
            'is_public' => true,
        ]);

        if ($ticket->first_responded_at === null) {
            $ticket->update(['first_responded_at' => now()]);
        }
        if (in_array($ticket->status, ['new', 'assigned', 'waiting_user'], true)) {
            $this->transitionStatus($ticket, 'in_progress', $agentId, 'Balasan dikirim via ' . strtoupper($channel));
        }

        if (in_array($channel, ['email', 'email_whatsapp'], true) && !empty($ticket->requester_email)) {
            $itSupport = (string) config('services.care_emails.it_support', 'itsupport@instituthijauindonesia.or.id');
            $this->dispatchEmail($ticket->requester_email, '[' . $ticket->ticket_number . '] Balasan: ' . $ticket->subject, $body, $itSupport);
        }
        if (in_array($channel, ['whatsapp', 'email_whatsapp'], true) && !empty($ticket->requester_phone)) {
            $this->dispatchWhatsApp($ticket->requester_phone, "[CARE {$ticket->ticket_number}]\n{$body}");
        }

        return $msg;
    }

    public function submitFeedback(Ticket $ticket, int $rating, ?string $comment, bool $confirmedResolved): TicketFeedback
    {
        $fb = TicketFeedback::updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'rating' => max(1, min(5, $rating)),
                'comment' => $comment,
                'confirmed_resolved' => $confirmedResolved,
            ]
        );

        $this->transitionStatus(
            $ticket,
            $confirmedResolved ? 'closed' : 'reopened',
            null,
            $confirmedResolved ? 'Dikonfirmasi selesai oleh pengguna' : 'Dibuka kembali oleh pengguna'
        );

        return $fb;
    }

    public function getOverviewStats(?array $managedProgramIds = null, bool $excludeIt = false): array
    {
        $base = function () use ($managedProgramIds, $excludeIt) {
            $q = Ticket::query();
            if ($managedProgramIds !== null) {
                if (empty($managedProgramIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('context_json->program_id', $managedProgramIds);
                }
            }
            if ($excludeIt) {
                $q->whereDoesntHave('category', fn ($c) => $c->where('slug', 'technical_support'))
                    ->whereDoesntHave('department', fn ($d) => $d->where('code', 'DTI'));
            }
            return $q;
        };

        $total = $base()->count();
        $newCount = $base()->where('status', 'new')->count();
        $inProgressCount = $base()->whereIn('status', ['assigned', 'in_progress', 'waiting_user', 'waiting_internal', 'reopened'])->count();
        $resolvedClosedCount = $base()->whereIn('status', ['resolved', 'closed'])->count();
        $slaBreached = $base()->whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', now())
            ->count();

        $byPlatform = $base()->selectRaw('source_platform, count(*) as total')
            ->groupBy('source_platform')
            ->pluck('total', 'source_platform')
            ->all();

        $byCategory = ServiceCategory::query()
            ->withCount([])
            ->get()
            ->map(fn ($c) => [
                'name' => $c->name,
                'count' => $base()->where('service_category_id', $c->id)->count(),
            ])
            ->all();

        return [
            'total_tickets' => $total,
            'unhandled_tickets' => $newCount,
            'in_progress_tickets' => $inProgressCount,
            'completed_tickets' => $resolvedClosedCount,
            'sla_breached_tickets' => $slaBreached,
            'by_platform' => $byPlatform,
            'by_category' => $byCategory,
        ];
    }

    private function notifyTicketCreated(Ticket $ticket): void
    {
        $msg = "Permintaan layanan Anda telah diterima oleh CARE Institut Hijau Indonesia.\nNomor Tiket: {$ticket->ticket_number}\nSubjek: {$ticket->subject}";
        if (!empty($ticket->requester_email)) {
            $this->dispatchEmail($ticket->requester_email, "[{$ticket->ticket_number}] Tiket Diterima - CARE IHI", $msg);
        }

        // Notifikasi instan Email + Aplikasi PWA ke Admin pada Bidang terkait (WA dikirim berkala tiap 5 jam)
        $admins = User::query()
            ->where(function ($q) use ($ticket) {
                $q->whereNull('department_id');
                if ($ticket->department_id) {
                    $q->orWhere('department_id', $ticket->department_id);
                }
            })
            ->get();

        $deptName = $ticket->department?->name ?? 'Semua Bidang';
        $catSlug = $ticket->category?->slug ?? 'consultation';
        $ticketMailBody = "Ada tiket baru masuk ke bidang {$deptName}:\n"
            . "Nomor Tiket: {$ticket->ticket_number}\n"
            . "Sumber: " . strtoupper($ticket->source_platform) . "\n"
            . "Pengaju: {$ticket->requester_name}\n"
            . "Subjek: {$ticket->subject}\n"
            . "Deskripsi: {$ticket->description}\n\n"
            . "Kelola di Dashboard CARE: " . route('care.admin.ticket', $ticket->ticket_number);

        $notifiedEmails = [];
        foreach ($admins as $admin) {
            if ($admin->notify_pwa ?? true) {
                CareNotification::create([
                    'user_id' => $admin->id,
                    'ticket_id' => $ticket->id,
                    'title' => 'Pengaduan/Layanan Baru: ' . $ticket->ticket_number,
                    'body' => "[{$deptName}] {$ticket->subject} oleh {$ticket->requester_name}",
                    'url' => route('care.admin.ticket', $ticket->ticket_number),
                ]);
            }

            if (($admin->notify_email ?? true) && !empty($admin->email)) {
                $this->dispatchEmail($admin->email, "[CARE {$ticket->ticket_number}] Tiket Baru - {$ticket->subject}", "Halo {$admin->name},\n\n" . $ticketMailBody);
                $notifiedEmails[] = strtolower($admin->email);
            }
        }

        // Routing khusus Tim IT (masing-masing fokus + DTI Official selalu CC di dispatchEmail)
        $itEmails = config('services.care_emails', []);
        $roleRecipients = [];
        if ($catSlug === 'technical_support') {
            if (!empty($itEmails['it_support'])) {
                $roleRecipients[] = $itEmails['it_support'];
            }
            if (!empty($itEmails['rnd'])) {
                $roleRecipients[] = $itEmails['rnd'];
            }
        } elseif ($catSlug === 'suggestion') {
            if (!empty($itEmails['innovation'])) {
                $roleRecipients[] = $itEmails['innovation'];
            }
        }

        if (empty($notifiedEmails) && empty($roleRecipients) && !empty($itEmails['official_it'])) {
            $roleRecipients[] = $itEmails['official_it'];
        }

        foreach (array_unique($roleRecipients) as $rcpt) {
            if (!in_array(strtolower($rcpt), $notifiedEmails, true)) {
                $this->dispatchEmail($rcpt, "[CARE {$ticket->ticket_number}] Tiket Baru - {$ticket->subject}", $ticketMailBody);
            }
        }
    }

    /**
     * Kirim ringkasan WhatsApp setiap 5 jam sekali ke masing-masing admin yang memiliki tiket belum selesai.
     */
    public function sendFiveHourWhatsAppDigest(bool $force = false): array
    {
        $cutoff = now()->subHours(5);
        $staffRoles = ['super_admin', 'service_manager', 'department_admin', 'service_agent', 'technical_support', 'approver'];
        $admins = User::with('department:id,name')
            ->whereIn('role', $staffRoles)
            ->where('notify_whatsapp', true)
            ->whereNotNull('whatsapp_number')
            ->where('whatsapp_number', '!=', '')
            ->get();

        $sentCount = 0;
        $skippedCooldown = 0;
        $skippedNoTickets = 0;
        $details = [];

        foreach ($admins as $admin) {
            if (!$force && $admin->last_wa_digest_at && $admin->last_wa_digest_at->greaterThan($cutoff)) {
                $skippedCooldown++;
                continue;
            }

            $baseQuery = Ticket::query()->whereNotIn('status', ['resolved', 'closed']);
            if ($admin->role === 'department_admin') {
                $managedIds = $admin->getManagedProgramIds();
                if (!empty($managedIds)) {
                    $baseQuery->whereIn('context_json->program_id', $managedIds);
                } elseif ($admin->department_id) {
                    $baseQuery->where('department_id', $admin->department_id);
                } else {
                    $baseQuery->whereRaw('1 = 0');
                }
            } elseif ($admin->department_id) {
                $baseQuery->where('department_id', $admin->department_id);
            }

            $totalOpen = (clone $baseQuery)->count();
            if ($totalOpen === 0) {
                $skippedNoTickets++;
                continue;
            }

            $newCount = (clone $baseQuery)->where('status', 'new')->count();
            $inProgressCount = $totalOpen - $newCount;
            $deptLabel = $admin->department?->name ?? ($admin->specialty_label ?: 'Semua Bidang');

            $categoryBreakdown = (clone $baseQuery)
                ->leftJoin('service_categories', 'tickets.service_category_id', '=', 'service_categories.id')
                ->selectRaw("COALESCE(service_categories.name, 'Lainnya') as category_name, count(*) as total")
                ->groupBy('category_name')
                ->orderByDesc('total')
                ->get();

            $catLines = $categoryBreakdown
                ->map(fn ($row) => "- {$row->category_name}: *{$row->total} tiket*")
                ->implode("\n");

            $platformBreakdown = (clone $baseQuery)
                ->selectRaw('source_platform, count(*) as total')
                ->groupBy('source_platform')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => strtoupper((string) $row->source_platform) . ": {$row->total}")
                ->implode(' | ');

            $waText = "Halo {$admin->name} ({$deptLabel}),\n"
                . "Laporan berkala 5 jam *CARE Melayani IHI*:\n"
                . "Total belum selesai: *{$totalOpen} tiket* ({$newCount} baru, {$inProgressCount} diproses)\n\n"
                . "*Rincian Per Kategori:*\n{$catLines}\n\n"
                . ($platformBreakdown ? "*Sumber Platform:* {$platformBreakdown}\n\n" : '')
                . "Buka Dashboard CARE: " . url('/admin');

            $this->dispatchWhatsApp($admin->whatsapp_number, $waText);
            $admin->update(['last_wa_digest_at' => now()]);

            CareAuditLog::create([
                'actor_id' => $admin->id,
                'action' => 'care.wa_digest_sent',
                'target_type' => 'user',
                'target_id' => $admin->id,
                'details_json' => [
                    'open_tickets' => $totalOpen,
                    'department' => $deptLabel,
                    'by_category' => $categoryBreakdown->pluck('total', 'category_name')->all(),
                ],
                'created_at' => now(),
            ]);

            $sentCount++;
            $details[] = [
                'admin' => $admin->name,
                'phone' => $admin->whatsapp_number,
                'department' => $deptLabel,
                'open_tickets' => $totalOpen,
                'by_category' => $categoryBreakdown->pluck('total', 'category_name')->all(),
                'message_preview' => $waText,
            ];
        }

        return [
            'sent' => $sentCount,
            'skipped_cooldown' => $skippedCooldown,
            'skipped_no_tickets' => $skippedNoTickets,
            'details' => $details,
        ];
    }

    private function dispatchEmail(string $to, string $subject, string $body, ?string $replyTo = null): void
    {
        $officialIt = (string) config('services.care_emails.official_it', 'dti@instituthijauindonesia.or.id');
        try {
            Mail::raw($body, function ($message) use ($to, $subject, $officialIt, $replyTo) {
                $message->to($to)->subject($subject);
                if ($officialIt !== '' && strtolower($to) !== strtolower($officialIt)) {
                    $message->cc($officialIt);
                }
                if ($replyTo) {
                    $message->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('CARE Email dispatch skipped: ' . $e->getMessage());
        }
    }

    private function dispatchWhatsApp(string $phone, string $message): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $token = (string) config('services.fonnte.token', '');
        if ($token === '') {
            return;
        }
        try {
            Http::timeout(4)
                ->withHeaders(['Authorization' => $token])
                ->post((string) config('services.fonnte.endpoint', 'https://api.fonnte.com/send'), [
                    'target' => $phone,
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            Log::warning('CARE WhatsApp dispatch skipped: ' . $e->getMessage());
        }
    }

    public static function lookupProgramWhatsappMap(array $emails): array
    {
        $cleanEmails = collect($emails)
            ->map(fn ($e) => Str::lower(trim((string) $e)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($cleanEmails)) {
            return [];
        }

        $map = [];
        try {
            $rows = DB::connection('program_mysql')
                ->table('users')
                ->join('user_biodata_values', 'users.id', '=', 'user_biodata_values.user_id')
                ->leftJoin('biodata_fields', 'user_biodata_values.biodata_field_id', '=', 'biodata_fields.id')
                ->whereIn(DB::raw('LOWER(users.email)'), $cleanEmails)
                ->where(function ($q) {
                    $q->where('user_biodata_values.biodata_field_id', 3)
                        ->orWhereRaw("LOWER(COALESCE(biodata_fields.name, '')) LIKE '%whatsapp%'")
                        ->orWhereRaw("LOWER(COALESCE(biodata_fields.name, '')) LIKE '%telepon%'")
                        ->orWhereRaw("LOWER(COALESCE(biodata_fields.name, '')) LIKE '%hp%'");
                })
                ->whereNotNull('user_biodata_values.value')
                ->where('user_biodata_values.value', '!=', '')
                ->select('users.email', 'user_biodata_values.value', 'user_biodata_values.biodata_field_id')
                ->get();

            foreach ($rows as $r) {
                $emailKey = Str::lower(trim((string) $r->email));
                $val = trim((string) $r->value);
                if ($val === '' || $val === '-') {
                    continue;
                }
                if (!isset($map[$emailKey]) || (int) $r->biodata_field_id === 3) {
                    $map[$emailKey] = $val;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Lookup WA Portal Program dilewati: ' . $e->getMessage());
        }

        return $map;
    }
}
