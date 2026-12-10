<?php

namespace App\Http\Controllers;

use App\Models\WaDivision;
use App\Models\WaOperator;
use App\Models\WaQueueTicket;
use App\Models\WaSubdivision;
use App\Services\WhatsAppQueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsAppQueueController extends Controller
{
    public function __construct(protected WhatsAppQueueService $service)
    {
    }

    /**
     * Isolated Fonnte / WhatsApp Official Webhook
     */
    public function webhook(Request $request)
    {
        $sender = (string) ($request->input('sender') ?? $request->input('pengirim') ?? $request->input('phone') ?? $request->input('from') ?? '');
        $message = (string) ($request->input('message') ?? $request->input('pesan') ?? $request->input('text') ?? '');
        $name = $request->input('name') ?? $request->input('pushname');

        if ($request->boolean('isgroup') || str_contains($sender, '@g.us')) {
            return response()->json(['status' => 'ignored', 'reason' => 'group_message']);
        }

        if (trim($sender) === '' || trim($message) === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'empty sender or message']);
        }

        $result = $this->service->handleInbound($sender, $message, $name ? (string) $name : null);

        \Illuminate\Support\Facades\Cache::put('wa_last_webhook', [
            'at' => now()->format('d M Y H:i:s'),
            'sender' => $sender,
            'message' => Str::limit($message, 80),
            'status' => $result['status'],
        ], now()->addDays(7));

        return response()->json([
            'status' => $result['status'],
            'ticket_number' => $result['ticket']?->ticket_number ?? null,
            'reply' => $result['reply'] ?? null,
        ]);
    }

    /**
     * Isolated WhatsApp Queue & Operator Dashboard
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $isSuper = $user->isSuperAdmin();
        $managedProgramIds = collect($user->managed_program_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values()->all();

        $divisionQuery = WaDivision::with(['subdivisions', 'operators'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if (! $isSuper) {
            $divisionQuery->whereIn('program_id', ! empty($managedProgramIds) ? $managedProgramIds : [-1]);
        }

        $divisions = $divisionQuery->get();
        $allowedDivisionIds = $divisions->pluck('id')->all();

        $ticketQuery = WaQueueTicket::with(['division', 'subdivision', 'operator', 'logs'])
            ->when(! $isSuper, fn ($q) => $q->whereIn('wa_division_id', ! empty($allowedDivisionIds) ? $allowedDivisionIds : [-1]))
            ->when($request->filled('division_id'), fn ($q) => $q->where('wa_division_id', $request->integer('division_id')))
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->string('state')->value()))
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = $request->string('q')->trim()->value();
                $q->where(function ($sub) use ($search) {
                    $sub->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('sender_phone', 'like', "%{$search}%")
                        ->orWhere('verified_name', 'like', "%{$search}%")
                        ->orWhere('verified_nip', 'like', "%{$search}%")
                        ->orWhere('initial_question', 'like', "%{$search}%");
                });
            })
            ->latest('last_message_at')
            ->latest('id');

        $tickets = $ticketQuery->paginate(20)->withQueryString();

        $activeTicket = null;
        if ($request->filled('ticket')) {
            $activeTicket = WaQueueTicket::with(['division', 'subdivision', 'operator', 'logs'])
                ->where('ticket_number', $request->string('ticket')->value())
                ->first();
        }
        if (! $activeTicket && $tickets->isNotEmpty()) {
            $activeTicket = $tickets->first();
        }

        $stats = [
            'serving' => WaQueueTicket::when(! $isSuper, fn ($q) => $q->whereIn('wa_division_id', $allowedDivisionIds ?: [-1]))->where('state', 'serving')->count(),
            'queued' => WaQueueTicket::when(! $isSuper, fn ($q) => $q->whereIn('wa_division_id', $allowedDivisionIds ?: [-1]))->where('state', 'queued')->count(),
            'closed_today' => WaQueueTicket::when(! $isSuper, fn ($q) => $q->whereIn('wa_division_id', $allowedDivisionIds ?: [-1]))->where('state', 'closed')->whereDate('closed_at', now()->toDateString())->count(),
            'divisions' => $divisions->count(),
        ];

        $portalPrograms = collect();
        if ($isSuper) {
            $portalPrograms = $this->fetchPortalPrograms();
        }

        $fonnteConfigured = trim((string) config('services.fonnte.token', '')) !== '';
        $lastWebhook = \Illuminate\Support\Facades\Cache::get('wa_last_webhook');
        $lastDispatch = \Illuminate\Support\Facades\Cache::get('wa_last_dispatch');
        $operationalHours = WhatsAppQueueService::getOperationalHours();
        $isWithinHours = WhatsAppQueueService::isWithinOperationalHours();

        return view('care.admin.whatsapp', compact(
            'isSuper',
            'divisions',
            'tickets',
            'activeTicket',
            'stats',
            'portalPrograms',
            'fonnteConfigured',
            'lastWebhook',
            'lastDispatch',
            'operationalHours',
            'isWithinHours'
        ));
    }

    public function storeDivision(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:300'],
            'program_id' => ['nullable'],
            'program_name' => ['nullable', 'string', 'max:150'],
            'custom_program_name' => ['nullable', 'string', 'max:150'],
            'requires_identity_verification' => ['nullable', 'boolean'],
        ]);

        $programId = is_numeric($data['program_id'] ?? null) ? (int) $data['program_id'] : null;
        $programName = $programId
            ? ($data['program_name'] ?? null)
            : (trim((string) ($data['custom_program_name'] ?? '')) ?: null);

        $slug = Str::slug($data['name']) ?: 'divisi';
        $base = $slug;
        $i = 2;
        while (WaDivision::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        WaDivision::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'program_id' => $programId,
            'program_name' => $programName,
            'requires_identity_verification' => $request->boolean('requires_identity_verification', true),
            'sort_order' => (WaDivision::max('sort_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        return back()->with('success', "Divisi WhatsApp \"{$data['name']}\" berhasil dibuat.");
    }

    public function deleteDivision(WaDivision $division)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $division->delete();
        return back()->with('success', 'Divisi WhatsApp dihapus.');
    }

    public function storeSubdivision(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'wa_division_id' => ['required', 'exists:wa_divisions,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        WaSubdivision::create([
            'wa_division_id' => $data['wa_division_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => (WaSubdivision::where('wa_division_id', $data['wa_division_id'])->max('sort_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        return back()->with('success', "Bidang \"{$data['name']}\" berhasil ditambahkan.");
    }

    public function deleteSubdivision(WaSubdivision $subdivision)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $subdivision->delete();
        return back()->with('success', 'Bidang dihapus.');
    }

    public function storeOperator(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'wa_division_id' => ['required', 'exists:wa_divisions,id'],
            'wa_subdivision_id' => ['nullable', 'exists:wa_subdivisions,id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
        ]);

        $phone = WhatsAppQueueService::normalizePhone($data['phone']);

        WaOperator::create([
            'wa_division_id' => $data['wa_division_id'],
            'wa_subdivision_id' => $data['wa_subdivision_id'] ?? null,
            'name' => $data['name'],
            'phone' => $phone,
            'is_active' => true,
        ]);

        return back()->with('success', "Operator {$data['name']} ({$phone}) berhasil didelegasikan.");
    }

    public function deleteOperator(WaOperator $operator)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $operator->delete();
        return back()->with('success', 'Delegasi operator dihapus.');
    }

    public function serveTicket(WaQueueTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $this->service->serveTicket($ticket, null, auth()->user()->name);

        return redirect()->route('care.admin.whatsapp.index', ['ticket' => $ticket->ticket_number])
            ->with('success', "Tiket {$ticket->ticket_number} (Antrian #{$ticket->queue_number}) sekarang berstatus Sedang Melayani.");
    }

    public function replyTicket(Request $request, WaQueueTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
        ]);

        if ($ticket->state === 'queued') {
            $this->service->serveTicket($ticket, null, auth()->user()->name);
        }

        $this->service->replyFromDashboard($ticket, $data['message'], auth()->user()->name);

        return redirect()->route('care.admin.whatsapp.index', ['ticket' => $ticket->ticket_number])
            ->with('success', 'Balasan terkirim ke WhatsApp pengguna.');
    }

    public function closeTicket(Request $request, WaQueueTicket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $data = $request->validate([
            'closing_comment' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'closing_comment.required' => 'Komentar akhir wajib diisi sebelum menyelesaikan layanan.',
        ]);

        $this->service->closeTicket($ticket, $data['closing_comment'], auth()->user()->name);

        return redirect()->route('care.admin.whatsapp.index', ['ticket' => $ticket->ticket_number])
            ->with('success', "Tiket {$ticket->ticket_number} selesai & komentar akhir terkirim ke pengguna.");
    }

    public function updateOperationalHours(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        \Illuminate\Support\Facades\Cache::forever('wa_operational_hours', [
            'enabled' => $request->boolean('enabled', false),
            'start' => $data['start'],
            'end' => $data['end'],
        ]);

        return back()->with('success', "Jam operasional WhatsApp diperbarui ({$data['start']} - {$data['end']} WIB).");
    }

    public function simulateInbound(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'name' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $res = $this->service->handleInbound($data['phone'], $data['message'], $data['name'] ?? 'Simulasi User');

        return redirect()->route('care.admin.whatsapp.index', ['ticket' => $res['ticket']?->ticket_number])
            ->with('success', 'Simulasi pesan masuk diproses (' . $res['status'] . ').');
    }

    private function authorizeTicketAccess(WaQueueTicket $ticket): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return;
        }
        $managed = collect($user->managed_program_ids ?? [])->map(fn ($id) => (int) $id)->all();
        $divProgramId = (int) ($ticket->division?->program_id ?? 0);
        abort_unless($divProgramId > 0 && in_array($divProgramId, $managed, true), 403);
    }

    private function fetchPortalPrograms()
    {
        try {
            $portalUrl = rtrim((string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id'), '/');
            $res = Http::timeout(4)->acceptJson()->get($portalUrl . '/api/programs');
            if ($res->successful()) {
                $rows = $res->json('data') ?? $res->json() ?? [];
                if (is_array($rows) && ! empty($rows)) {
                    return collect($rows)
                        ->filter(fn ($p) => ! empty($p['id']) && ! empty($p['name']))
                        ->map(fn ($p) => (object) ['id' => (int) $p['id'], 'name' => (string) $p['name']])
                        ->sortBy('name')
                        ->values();
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke DB jika tersedia
        }

        try {
            return DB::connection('portal_mysql')->table('programs')->select('id', 'name')->orderBy('name')->get();
        } catch (\Throwable $e) {
            return \App\Models\CareTicket::whereNotNull('program_id')
                ->whereNotNull('program_name')
                ->select('program_id as id', 'program_name as name')
                ->distinct()
                ->orderBy('program_name')
                ->get();
        }
    }
}
