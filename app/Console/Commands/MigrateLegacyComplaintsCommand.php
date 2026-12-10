<?php

namespace App\Console\Commands;

use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketStatusHistory;
use App\Services\CareService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MigrateLegacyComplaintsCommand extends Command
{
    protected $signature = 'care:migrate-legacy {--dry-run : Simulasi tanpa menulis ke database CARE}';

    protected $description = 'Menyalin data pengaduan lama dari E-Learning (complaints) dan Portal Program (gtu_consultations) ke database CARE';

    public function handle(CareService $careService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $careService->ensureDefaults();

        $categories = ServiceCategory::all()->keyBy('slug');
        $summary = [
            ['Sumber', 'Ditemukan', 'Disalin', 'Dilewati (Sudah Ada / Error)'],
        ];

        // 1. Copy E-Learning complaints (DB direct, fallback to REST API)
        $elFound = 0;
        $elCopied = 0;
        $elSkipped = 0;
        $elRows = collect();

        try {
            $elConn = DB::connection('elearning_mysql');
            if (Schema::connection('elearning_mysql')->hasTable('complaints')) {
                $elRows = $elConn->table('complaints')->orderBy('id')->get();
            }
        } catch (\Throwable $e) {
            $this->warn('Koneksi elearning_mysql dilewati, mencoba via API E-Learning: ' . $e->getMessage());
        }

        if ($elRows->isEmpty()) {
            $elearningUrl = rtrim((string) config('services.elearning.url', 'https://e-learning.instituthijauindonesia.or.id'), '/');
            $clientKey = (string) config('services.elearning.client_key', 'ihi-care-integration-key');
            try {
                $page = 1;
                do {
                    $resp = Http::timeout(8)
                        ->withHeaders(['Accept' => 'application/json', 'X-CARE-CLIENT-KEY' => $clientKey])
                        ->get("{$elearningUrl}/api/v1/complaints", ['per_page' => 100, 'page' => $page]);
                    if (!$resp->successful()) {
                        break;
                    }
                    $items = $resp->json('data.data') ?? [];
                    foreach ($items as $item) {
                        $elRows->push((object) $item);
                    }
                    $lastPage = (int) ($resp->json('data.last_page') ?? 1);
                    $page++;
                } while ($page <= $lastPage);
            } catch (\Throwable $e) {
                $this->warn('API E-Learning tidak terjangkau: ' . $e->getMessage());
            }
        }

        $elFound = $elRows->count();
        $waMap = CareService::lookupProgramWhatsappMap($elRows->pluck('user_email')->filter()->all());
        foreach ($elRows as $row) {
            $legacyRef = 'elearning:complaint:' . $row->id;
            $dedup = hash('sha256', $legacyRef);
            if (Ticket::where('dedup_hash', $dedup)->exists()) {
                $elSkipped++;
                continue;
            }

            if ($dryRun) {
                $elCopied++;
                continue;
            }

            $catSlug = match (strtoupper((string) ($row->type ?? ''))) {
                'IT' => 'technical_support',
                'PROGRAM', 'PELANGGARAN' => 'complaint',
                default => 'consultation',
            };
            $cat = $categories->get($catSlug) ?? $categories->first();
            $status = in_array(Str::lower((string) ($row->status ?? '')), ['resolved', 'closed', 'selesai', 'done'], true)
                ? 'resolved'
                : (Str::lower((string) ($row->status ?? '')) === 'processed' ? 'in_progress' : 'new');

            $reqEmail = $row->user_email ?? null;
            $reqPhone = $reqEmail ? ($waMap[Str::lower(trim((string) $reqEmail))] ?? null) : null;

            $nextSeq = (Ticket::max('id') ?? 0) + 1;
            $ticket = Ticket::create([
                'ticket_number' => sprintf('CARE-%s-%04d', now()->format('Y'), $nextSeq),
                'source_platform' => 'elearning',
                'requester_name' => $row->user_name ?? 'Peserta E-Learning',
                'requester_email' => $reqEmail,
                'requester_phone' => $reqPhone,
                'service_category_id' => $cat?->id,
                'department_id' => $cat?->default_department_id,
                'subject' => Str::limit((string) ($row->subject ?? 'Pengaduan E-Learning'), 210),
                'description' => (string) ($row->content ?? ''),
                'context_json' => [
                    'legacy_ref' => $legacyRef,
                    'legacy_complaint_id' => (int) $row->id,
                    'type' => $row->type ?? null,
                    'program_id' => $row->program_id ?? null,
                    'program_name' => $row->program_name ?? null,
                    'evidence_link' => $row->evidence_link ?? null,
                ],
                'priority' => $cat?->default_priority ?? 'normal',
                'status' => $status,
                'sla_due_at' => now()->addMinutes($cat?->sla_resolution_minutes ?? 1440),
                'dedup_hash' => $dedup,
            ]);

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_type' => 'user',
                'sender_name' => $ticket->requester_name,
                'channel' => 'web',
                'body' => $ticket->description,
                'is_public' => true,
            ]);

            if (!empty($row->admin_response)) {
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'sender_type' => 'agent',
                    'sender_name' => 'Admin E-Learning',
                    'channel' => 'web',
                    'body' => (string) $row->admin_response,
                    'is_public' => true,
                ]);
            }

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => $status,
                'note' => 'Migrasi data dari E-Learning',
                'created_at' => now(),
            ]);

            $elCopied++;
        }
        $summary[] = ['E-Learning (complaints)', $elFound, $elCopied, $elSkipped];

        // 2. Copy Portal Program gtu_consultations
        $prFound = 0;
        $prCopied = 0;
        $prSkipped = 0;
        try {
            $prConn = DB::connection('program_mysql');
            if (Schema::connection('program_mysql')->hasTable('gtu_consultations')) {
                $rows = $prConn->table('gtu_consultations')
                    ->leftJoin('users', 'gtu_consultations.user_id', '=', 'users.id')
                    ->leftJoin('programs', 'gtu_consultations.program_id', '=', 'programs.id')
                    ->select('gtu_consultations.*', 'users.name as user_name', 'users.email as user_email', 'programs.name as program_name')
                    ->orderBy('gtu_consultations.id')
                    ->get();
                $prFound = $rows->count();
                $prWaMap = CareService::lookupProgramWhatsappMap($rows->pluck('user_email')->filter()->all());

                foreach ($rows as $row) {
                    $legacyRef = 'program:gtu:' . $row->id;
                    $dedup = hash('sha256', $legacyRef);
                    if (Ticket::where('dedup_hash', $dedup)->exists()) {
                        $prSkipped++;
                        continue;
                    }

                    if ($dryRun) {
                        $prCopied++;
                        continue;
                    }

                    $cat = $categories->get('consultation') ?? $categories->first();
                    $isAnswered = !empty($row->reply) || in_array(Str::lower((string) ($row->status ?? '')), ['answered', 'resolved', 'closed', 'selesai'], true);
                    $status = $isAnswered ? 'resolved' : 'new';

                    $reqEmail = $row->user_email ?? null;
                    $reqPhone = $reqEmail ? ($prWaMap[Str::lower(trim((string) $reqEmail))] ?? null) : null;

                    $nextSeq = (Ticket::max('id') ?? 0) + 1;
                    $ticket = Ticket::create([
                        'ticket_number' => sprintf('CARE-%s-%04d', now()->format('Y'), $nextSeq),
                        'source_platform' => 'program',
                        'requester_name' => $row->user_name ?? 'Peserta Program',
                        'requester_email' => $reqEmail,
                        'requester_phone' => $reqPhone,
                        'service_category_id' => $cat?->id,
                        'department_id' => $cat?->default_department_id,
                        'subject' => Str::limit((string) ($row->subject ?? 'Konsultasi GTU Program'), 210),
                        'description' => (string) ($row->question ?? ''),
                        'context_json' => [
                            'legacy_ref' => $legacyRef,
                            'program_id' => $row->program_id ?? null,
                            'program_name' => $row->program_name ?? null,
                        ],
                        'priority' => $cat?->default_priority ?? 'normal',
                        'status' => $status,
                        'sla_due_at' => now()->addMinutes($cat?->sla_resolution_minutes ?? 1440),
                        'dedup_hash' => $dedup,
                    ]);

                    TicketMessage::create([
                        'ticket_id' => $ticket->id,
                        'sender_type' => 'user',
                        'sender_name' => $ticket->requester_name,
                        'channel' => 'web',
                        'body' => $ticket->description,
                        'is_public' => true,
                    ]);

                    if (!empty($row->reply)) {
                        TicketMessage::create([
                            'ticket_id' => $ticket->id,
                            'sender_type' => 'agent',
                            'sender_name' => 'Tim Program GTU',
                            'channel' => 'web',
                            'body' => (string) $row->reply,
                            'is_public' => true,
                        ]);
                    }

                    TicketStatusHistory::create([
                        'ticket_id' => $ticket->id,
                        'from_status' => null,
                        'to_status' => $status,
                        'note' => 'Migrasi data lama dari Portal Program (GTU)',
                        'created_at' => now(),
                    ]);

                    $prCopied++;
                }
            }
        } catch (\Throwable $e) {
            $this->warn('Koneksi program_mysql dilewati: ' . $e->getMessage());
        }
        $summary[] = ['Portal Program (gtu_consultations)', $prFound, $prCopied, $prSkipped];

        // 3. Backfill requester_phone on existing CARE tickets from Portal Program biodata
        $missingPhoneTickets = Ticket::whereNotNull('requester_email')
            ->where(function ($q) {
                $q->whereNull('requester_phone')->orWhere('requester_phone', '');
            })
            ->get(['id', 'requester_email']);

        $waUpdated = 0;
        if ($missingPhoneTickets->isNotEmpty()) {
            $backfillMap = CareService::lookupProgramWhatsappMap($missingPhoneTickets->pluck('requester_email')->all());
            foreach ($missingPhoneTickets as $mt) {
                $phone = $backfillMap[Str::lower(trim((string) $mt->requester_email))] ?? null;
                if ($phone) {
                    if (!$dryRun) {
                        Ticket::where('id', $mt->id)->update(['requester_phone' => $phone]);
                    }
                    $waUpdated++;
                }
            }
        }
        $summary[] = ['Backfill WhatsApp (Portal Program)', $missingPhoneTickets->count(), $waUpdated, $missingPhoneTickets->count() - $waUpdated];

        $this->info($dryRun ? 'Mode DRY-RUN (tidak ada perubahan ditulis):' : 'Migrasi data layanan lama ke CARE selesai:');
        $this->table($summary[0], array_slice($summary, 1));

        return self::SUCCESS;
    }
}
