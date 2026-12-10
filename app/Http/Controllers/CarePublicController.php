<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Services\CareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CarePublicController extends Controller
{
    public function __construct(private CareService $careService)
    {
    }

    public function index()
    {
        $this->careService->ensureDefaults();
        $categories = ServiceCategory::where('is_active', true)->orderBy('id')->get();
        return view('care.public.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'requester_name' => ['required', 'string', 'max:150'],
            'requester_email' => ['required', 'email', 'max:150'],
            'requester_phone' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'in:public,program,elearning,forum,alumni'],
            'program_id' => ['nullable', 'integer'],
            'service_type' => ['required', 'string', 'max:60'],
            'sub_topic' => ['nullable', 'string', 'max:120'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'subject' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx'],
        ]);

        $programId = !empty($validated['program_id']) ? (int) $validated['program_id'] : null;
        $programName = null;
        if ($programId && !app()->runningUnitTests()) {
            try {
                $programName = \Illuminate\Support\Facades\DB::connection('program_mysql')
                    ->table('programs')
                    ->where('id', $programId)
                    ->value('name');
            } catch (\Throwable $e) {
                $programName = null;
            }
        }

        $res = $this->careService->createTicket(array_merge($validated, [
            'source' => $validated['source'] ?? ($programId ? 'program' : 'public'),
            'channel' => 'web',
            'context' => [
                'platform' => $validated['source'] ?? ($programId ? 'program' : 'public'),
                'program_id' => $programId,
                'program_name' => $programName,
                'sub_topic' => $validated['sub_topic'] ?? null,
                'submitted_via' => Auth::check() ? 'authenticated_portal' : 'public_portal',
            ],
        ]));

        $ticket = $res['ticket'];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('care-attachments/' . $ticket->ticket_number, 'public');
            TicketAttachment::create([
                'ticket_id' => $ticket->id,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize(),
            ]);
        }

        return redirect()->route('care.public.track', ['ticket_number' => $ticket->ticket_number])
            ->with('success', 'Permintaan layanan berhasil dikirim! Simpan nomor tiket Anda: ' . $ticket->ticket_number);
    }

    public function myTickets()
    {
        $this->careService->ensureDefaults();
        $user = Auth::user();
        $tickets = Ticket::with(['category:id,name', 'department:id,name'])
            ->where('requester_email', $user->email)
            ->latest('id')
            ->paginate(15);

        $categories = ServiceCategory::where('is_active', true)->orderBy('id')->get();
        $programs = collect();
        if (!app()->runningUnitTests()) {
            try {
                $programs = \Illuminate\Support\Facades\DB::connection('program_mysql')
                    ->table('programs')
                    ->orderBy('name')
                    ->get(['id', 'name']);
            } catch (\Throwable $e) {
                $programs = collect();
            }
        }

        return view('care.public.my-tickets', compact('tickets', 'categories', 'programs', 'user'));
    }

    public function track(Request $request)
    {
        $ticketNumber = trim((string) $request->query('ticket_number', ''));
        $ticket = null;

        if ($ticketNumber !== '') {
            $ticket = Ticket::with([
                'category',
                'department',
                'assignedAgent:id,name',
                'messages' => fn ($q) => $q->where('is_public', true),
                'statusHistories',
                'feedback',
            ])->where('ticket_number', $ticketNumber)->first();
        }

        return view('care.public.track', compact('ticket', 'ticketNumber'));
    }

    public function reply(Request $request, string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_type' => 'user',
            'sender_name' => $ticket->requester_name,
            'channel' => 'web',
            'body' => $validated['body'],
            'is_public' => true,
        ]);

        if ($ticket->status === 'waiting_user') {
            $this->careService->transitionStatus($ticket, 'in_progress', null, 'Pengguna membalas melalui portal');
        }

        return redirect()->route('care.public.track', ['ticket_number' => $ticket->ticket_number])
            ->with('success', 'Balasan Anda berhasil dikirim.');
    }

    public function feedback(Request $request, string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'confirmed_resolved' => ['required', 'boolean'],
        ]);

        $this->careService->submitFeedback(
            $ticket,
            (int) $validated['rating'],
            $validated['comment'] ?? null,
            (bool) $validated['confirmed_resolved']
        );

        return redirect()->route('care.public.track', ['ticket_number' => $ticket->ticket_number])
            ->with('success', 'Terima kasih atas konfirmasi dan masukan Anda.');
    }
}
