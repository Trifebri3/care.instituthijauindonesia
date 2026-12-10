<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Services\CareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CareApiController extends Controller
{
    public function __construct(private CareService $careService)
    {
    }

    public function services(): JsonResponse
    {
        $this->careService->ensureDefaults();
        return response()->json([
            'success' => true,
            'services' => ServiceCategory::with('department:id,name,code')->where('is_active', true)->get(),
        ]);
    }

    public function overview(): JsonResponse
    {
        $this->careService->ensureDefaults();
        return response()->json([
            'success' => true,
            'overview' => $this->careService->getOverviewStats(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Ticket::query()
            ->with(['category:id,slug,name', 'department:id,name,code', 'assignedAgent:id,name'])
            ->latest('id');

        if ($platform = $request->string('source')->trim()->value()) {
            $query->where('source_platform', $platform);
        }
        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }
        if ($extId = $request->string('external_id')->trim()->value()) {
            $query->whereHas('externalUser', fn ($q) => $q->where('external_id', $extId));
        }

        return response()->json([
            'success' => true,
            'tickets' => $query->paginate(min(50, max(5, $request->integer('per_page', 15)))),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source' => ['nullable', 'string', 'max:40'],
            'service_type' => ['nullable', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:60'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'subject' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string', 'max:5000'],
            'user' => ['nullable', 'array'],
            'user.external_id' => ['nullable', 'string', 'max:80'],
            'user.name' => ['nullable', 'string', 'max:150'],
            'user.email' => ['nullable', 'email', 'max:150'],
            'user.phone' => ['nullable', 'string', 'max:40'],
            'context' => ['nullable', 'array'],
        ]);

        /** @var ApiClient|null $client */
        $client = $request->attributes->get('care_api_client');
        $result = $this->careService->createTicket($validated, $client);
        $ticket = $result['ticket'];

        return response()->json([
            'success' => true,
            'deduplicated' => $result['deduplicated'],
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'sla_due_at' => optional($ticket->sla_due_at)->toIso8601String(),
                'tracking_url' => route('care.public.track', ['ticket_number' => $ticket->ticket_number]),
                'message' => 'Permintaan berhasil diterima oleh CARE.',
            ],
        ], $result['deduplicated'] ? 200 : 201);
    }

    public function show(string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::with([
            'category:id,slug,name',
            'department:id,name,code',
            'assignedAgent:id,name',
            'messages' => fn ($q) => $q->where('is_public', true),
            'statusHistories',
            'attachments',
            'feedback',
        ])->where('ticket_number', $ticketNumber)->firstOrFail();

        return response()->json([
            'success' => true,
            'ticket' => $ticket,
        ]);
    }

    public function update(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate([
            'status' => ['nullable', 'in:' . implode(',', Ticket::STATUSES)],
            'priority' => ['nullable', 'in:' . implode(',', Ticket::PRIORITIES)],
        ]);

        if (!empty($validated['priority'])) {
            $ticket->update(['priority' => $validated['priority']]);
        }
        if (!empty($validated['status'])) {
            $ticket = $this->careService->transitionStatus($ticket, $validated['status'], null, 'Diperbarui melalui CARE API');
        }

        return response()->json(['success' => true, 'ticket' => $ticket]);
    }

    public function addMessage(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'channel' => ['nullable', 'string', 'max:30'],
        ]);

        $msg = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_type' => 'user',
            'sender_name' => $validated['sender_name'] ?? $ticket->requester_name,
            'channel' => $validated['channel'] ?? 'api',
            'body' => $validated['body'],
            'is_public' => true,
        ]);

        if ($ticket->status === 'waiting_user') {
            $this->careService->transitionStatus($ticket, 'in_progress', null, 'Pengguna membalas via API');
        }

        return response()->json(['success' => true, 'message' => $msg], 201);
    }

    public function assign(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate([
            'department_id' => ['nullable', 'integer'],
            'assigned_to_user_id' => ['nullable', 'integer'],
        ]);

        $ticket->update(array_filter($validated, fn ($v) => !is_null($v)));
        $this->careService->transitionStatus($ticket, 'assigned', null, 'Tiket ditugaskan via API');

        return response()->json(['success' => true, 'ticket' => $ticket->fresh()]);
    }

    public function uploadAttachment(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx'],
        ]);

        $file = $request->file('file');
        $path = $file->store('care-attachments/' . $ticket->ticket_number, 'public');

        $att = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json(['success' => true, 'attachment' => $att], 201);
    }

    public function resolve(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $ticket = $this->careService->transitionStatus($ticket, 'resolved', null, $request->input('note', 'Diselesaikan via API'));

        return response()->json(['success' => true, 'ticket' => $ticket]);
    }

    public function destroy(string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $ticket->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tiket CARE berhasil dihapus.',
        ]);
    }

    public function feedback(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'confirmed_resolved' => ['required', 'boolean'],
        ]);

        $fb = $this->careService->submitFeedback(
            $ticket,
            (int) $validated['rating'],
            $validated['comment'] ?? null,
            (bool) $validated['confirmed_resolved']
        );

        return response()->json(['success' => true, 'feedback' => $fb, 'ticket_status' => $ticket->fresh()->status]);
    }

    public function whatsappWebhook(Request $request): JsonResponse
    {
        $phone = (string) ($request->input('sender') ?? $request->input('phone') ?? '');
        $text = trim((string) ($request->input('message') ?? $request->input('text') ?? ''));

        if ($phone === '' || $text === '') {
            return response()->json(['success' => false, 'message' => 'Payload WhatsApp tidak lengkap.'], 422);
        }

        $res = $this->careService->createTicket([
            'source' => 'whatsapp',
            'channel' => 'whatsapp',
            'service_type' => 'consultation',
            'subject' => 'Pesan WhatsApp dari ' . $phone,
            'description' => $text,
            'requester_name' => $request->input('name', 'Pengguna WhatsApp ' . $phone),
            'requester_phone' => $phone,
        ]);

        return response()->json([
            'success' => true,
            'ticket_number' => $res['ticket']->ticket_number,
        ]);
    }
}
