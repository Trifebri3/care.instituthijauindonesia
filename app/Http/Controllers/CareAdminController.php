<?php

namespace App\Http\Controllers;

use App\Models\ApiClient;
use App\Models\CareNotification;
use App\Models\Department;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketInternalNote;
use App\Models\User;
use App\Services\CareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CareAdminController extends Controller
{
    public function __construct(private CareService $careService)
    {
    }

    public function loginForm()
    {
        if (Auth::check()) {
            return redirect()->route('care.admin.dashboard');
        }
        return view('care.admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('care.admin.dashboard'));
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function dashboard(Request $request)
    {
        $this->careService->ensureDefaults();
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->isSuperAdmin();
        $managedProgramIds = $isSuperAdmin ? null : $currentUser->getManagedProgramIds();

        $activeView = $request->string('view')->trim()->value() ?: 'inbox';
        if (!$isSuperAdmin && in_array($activeView, ['it', 'analytics', 'diagnostics', 'integrations'], true)) {
            $activeView = 'inbox';
        }

        $excludeIt = !$isSuperAdmin;
        $selectedProgramId = $request->integer('program_id') ?: null;
        $scopedProgramIds = $managedProgramIds;
        if ($managedProgramIds !== null && $selectedProgramId) {
            $scopedProgramIds = in_array($selectedProgramId, $managedProgramIds, true) ? [$selectedProgramId] : [];
        }

        $stats = $this->careService->getOverviewStats($scopedProgramIds, $excludeIt);

        $itStats = ['total' => 0, 'open' => 0, 'urgent' => 0, 'resolved' => 0];
        if ($isSuperAdmin) {
            $itBase = Ticket::query()->where(function ($q) {
                $q->whereHas('category', fn ($c) => $c->where('slug', 'technical_support'))
                    ->orWhereHas('department', fn ($d) => $d->where('code', 'DTI'));
            });
            $itStats = [
                'total' => (clone $itBase)->count(),
                'open' => (clone $itBase)->whereNotIn('status', ['resolved', 'closed'])->count(),
                'urgent' => (clone $itBase)->whereNotIn('status', ['resolved', 'closed'])->whereIn('priority', ['high', 'urgent'])->count(),
                'resolved' => (clone $itBase)->whereIn('status', ['resolved', 'closed'])->count(),
            ];
        }

        $managedProgramsList = collect();
        if (!$isSuperAdmin && !empty($managedProgramIds)) {
            $programNamesMap = [];
            if (!app()->runningUnitTests()) {
                try {
                    $programNamesMap = \Illuminate\Support\Facades\DB::connection('program_mysql')
                        ->table('programs')
                        ->whereIn('id', $managedProgramIds)
                        ->pluck('name', 'id')
                        ->all();
                } catch (\Throwable $e) {
                    $programNamesMap = [];
                }
            }

            foreach ($managedProgramIds as $pid) {
                $pCount = Ticket::query()
                    ->where('context_json->program_id', $pid)
                    ->whereDoesntHave('category', fn ($c) => $c->where('slug', 'technical_support'))
                    ->whereDoesntHave('department', fn ($d) => $d->where('code', 'DTI'))
                    ->count();

                $fallbackName = Ticket::query()
                    ->where('context_json->program_id', $pid)
                    ->first(['context_json'])?->context_json['program_name'] ?? null;

                $managedProgramsList->push((object) [
                    'id' => $pid,
                    'name' => $programNamesMap[$pid] ?? ($fallbackName ?: 'Program #' . $pid),
                    'count' => $pCount,
                ]);
            }
        }

        $query = Ticket::query()
            ->with(['category:id,name,slug', 'department:id,name,code', 'assignedAgent:id,name'])
            ->latest('id');

        if ($scopedProgramIds !== null) {
            if (empty($scopedProgramIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('context_json->program_id', $scopedProgramIds);
            }
        }

        if ($excludeIt) {
            $query->whereDoesntHave('category', fn ($c) => $c->where('slug', 'technical_support'))
                ->whereDoesntHave('department', fn ($d) => $d->where('code', 'DTI'));
        }

        if ($activeView === 'it' && $isSuperAdmin) {
            $query->where(function ($q) {
                $q->whereHas('category', fn ($c) => $c->where('slug', 'technical_support'))
                    ->orWhereHas('department', fn ($d) => $d->where('code', 'DTI'));
            });
        }

        if ($request->string('sla')->trim()->value() === 'breached') {
            $query->whereNotIn('status', ['resolved', 'closed'])
                ->whereNotNull('sla_due_at')
                ->where('sla_due_at', '<', now());
        }

        if ($source = $request->string('source')->trim()->value()) {
            $query->where('source_platform', $source);
        }
        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }
        if ($priority = $request->string('priority')->trim()->value()) {
            $query->where('priority', $priority);
        }
        if ($deptId = $request->integer('department_id')) {
            $query->where('department_id', $deptId);
        }
        if ($q = $request->string('q')->trim()->value()) {
            $query->where(function ($sub) use ($q) {
                $sub->where('ticket_number', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('requester_name', 'like', "%{$q}%")
                    ->orWhere('requester_email', 'like', "%{$q}%");
            });
        }

        $tickets = $query->paginate(15)->withQueryString();
        $departments = Department::orderBy('name')->get();
        $categories = ServiceCategory::orderBy('name')->get();
        $apiClients = ApiClient::orderBy('name')->get();
        $unreadNotificationsCount = CareNotification::where('user_id', Auth::id())->where('is_read', false)->count();

        return view('care.admin.dashboard', compact(
            'stats',
            'itStats',
            'activeView',
            'managedProgramsList',
            'selectedProgramId',
            'tickets',
            'departments',
            'categories',
            'apiClients',
            'unreadNotificationsCount'
        ));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'integer'],
            'specialty_label' => ['nullable', 'string', 'max:120'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'email' => $validated['email'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'department_id' => $validated['department_id'] ?: null,
            'specialty_label' => $validated['specialty_label'] ?? null,
            'notify_email' => $request->boolean('notify_email'),
            'notify_pwa' => $request->boolean('notify_pwa'),
            'notify_whatsapp' => $request->boolean('notify_whatsapp'),
        ]);

        return redirect()->route('care.admin.dashboard')
            ->with('success', 'Profil kontak WA, Email, dan Bidang Anda berhasil disimpan.');
    }

    public function unreadNotifications()
    {
        $items = CareNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->latest('id')
            ->limit(15)
            ->get();

        return response()->json([
            'unread_count' => $items->count(),
            'notifications' => $items,
        ]);
    }

    public function markNotificationsRead()
    {
        CareNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }

    public function triggerWaDigest()
    {
        $res = $this->careService->sendFiveHourWhatsAppDigest(false);

        return redirect()->route('care.admin.dashboard')
            ->with('success', "Ringkasan WA 5 jam diproses: {$res['sent']} terkirim, {$res['skipped_cooldown']} masih dalam jeda 5 jam.");
    }

    private function authorizeTicketAccess(Ticket $ticket): void
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->isSuperAdmin()) {
            return;
        }

        $isItTicket = ($ticket->category?->slug === 'technical_support') || ($ticket->department?->code === 'DTI');
        if ($isItTicket) {
            abort(403, 'Akses ditolak: Tiket kendala teknis/IT ditangani oleh Tim IT & Super Admin.');
        }

        $ticketProgramId = (int) ($ticket->context_json['program_id'] ?? 0);
        if ($ticketProgramId <= 0 || !in_array($ticketProgramId, $user->getManagedProgramIds(), true)) {
            abort(403, 'Akses ditolak: Tiket ini bukan berasal dari program yang Anda kelola.');
        }
    }

    public function showTicket(string $ticketNumber)
    {
        $this->careService->ensureDefaults();
        $ticket = Ticket::with([
            'category',
            'department',
            'assignedAgent:id,name,email',
            'messages',
            'internalNotes.author:id,name',
            'statusHistories',
            'attachments',
            'feedback',
        ])->where('ticket_number', $ticketNumber)->firstOrFail();

        $this->authorizeTicketAccess($ticket);

        $departments = Department::orderBy('name')->get();
        $agents = User::orderBy('name')->get(['id', 'name', 'role']);

        $resolvedProgramName = $ticket->context_json['program_name'] ?? null;
        $programId = $ticket->context_json['program_id'] ?? null;
        if (empty($resolvedProgramName) && !empty($programId) && !app()->runningUnitTests()) {
            try {
                $resolvedProgramName = \Illuminate\Support\Facades\DB::connection('program_mysql')
                    ->table('programs')
                    ->where('id', (int) $programId)
                    ->value('name');
            } catch (\Throwable $e) {
                $resolvedProgramName = null;
            }
        }

        return view('care.admin.ticket', compact('ticket', 'departments', 'agents', 'resolvedProgramName'));
    }

    public function updateTicket(Request $request, string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $this->authorizeTicketAccess($ticket);
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', Ticket::STATUSES)],
            'priority' => ['required', 'in:' . implode(',', Ticket::PRIORITIES)],
            'department_id' => ['nullable', 'integer'],
            'assigned_to_user_id' => ['nullable', 'integer'],
            'status_note' => ['nullable', 'string', 'max:255'],
        ]);

        $ticket->update([
            'priority' => $validated['priority'],
            'department_id' => $validated['department_id'] ?? $ticket->department_id,
            'assigned_to_user_id' => $validated['assigned_to_user_id'] ?? $ticket->assigned_to_user_id,
        ]);

        if ($ticket->status !== $validated['status']) {
            $this->careService->transitionStatus($ticket, $validated['status'], Auth::id(), $validated['status_note'] ?? 'Diperbarui oleh admin');
        }

        $this->syncToElearningComplaint($ticket->fresh(), null);

        return redirect()->route('care.admin.ticket', $ticket->ticket_number)
            ->with('success', 'Tiket berhasil diperbarui.');
    }

    public function quickResolve(string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $this->authorizeTicketAccess($ticket);

        if (!in_array($ticket->status, ['resolved', 'closed'], true)) {
            $this->careService->transitionStatus($ticket, 'resolved', Auth::id(), 'Diselesaikan cepat oleh ' . (Auth::user()?->name ?? 'Admin'));
            $this->syncToElearningComplaint($ticket->fresh(), null);
        }

        return back()->with('success', 'Tiket ' . $ticket->ticket_number . ' ditandai SELESAI (Resolved).');
    }

    public function replyTicket(Request $request, string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $this->authorizeTicketAccess($ticket);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'channel' => ['required', 'in:web,email,whatsapp,email_whatsapp'],
        ]);

        $this->careService->sendReply(
            $ticket,
            $validated['body'],
            $validated['channel'],
            Auth::id(),
            Auth::user()?->name
        );

        $this->syncToElearningComplaint($ticket->fresh(), $validated['body']);

        $channelLabel = $validated['channel'] === 'email_whatsapp' ? 'EMAIL & WHATSAPP' : strtoupper($validated['channel']);

        return redirect()->route('care.admin.ticket', $ticket->ticket_number)
            ->with('success', 'Balasan terkirim melalui kanal ' . $channelLabel . '.');
    }

    private function syncToElearningComplaint(Ticket $ticket, ?string $replyBody): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $complaintId = (int) ($ticket->context_json['legacy_complaint_id'] ?? 0);
        if ($ticket->source_platform !== 'elearning' || $complaintId <= 0) {
            return;
        }

        $elearningUrl = rtrim((string) config('services.elearning.url', 'https://e-learning.instituthijauindonesia.or.id'), '/');
        $clientKey = (string) config('services.elearning.client_key', 'ihi-care-integration-key');
        $mappedStatus = in_array($ticket->status, ['resolved', 'closed'], true)
            ? 'resolved'
            : (in_array($ticket->status, ['assigned', 'in_progress', 'waiting_user', 'waiting_internal'], true) ? 'processed' : 'pending');

        try {
            if ($replyBody) {
                \Illuminate\Support\Facades\Http::timeout(5)
                    ->withHeaders(['Accept' => 'application/json', 'X-CARE-CLIENT-KEY' => $clientKey])
                    ->post("{$elearningUrl}/api/v1/complaints/{$complaintId}/respond", [
                        'admin_response' => $replyBody,
                        'status' => $mappedStatus === 'resolved' ? 'resolved' : 'processed',
                        'notify_email' => false,
                    ]);
            } else {
                \Illuminate\Support\Facades\Http::timeout(5)
                    ->withHeaders(['Accept' => 'application/json', 'X-CARE-CLIENT-KEY' => $clientKey])
                    ->patch("{$elearningUrl}/api/v1/complaints/{$complaintId}", [
                        'status' => $mappedStatus,
                    ]);
            }
        } catch (\Throwable $e) {
            // Abaikan error jaringan agar UI CARE tetap responsif
        }
    }

    public function addInternalNote(Request $request, string $ticketNumber)
    {
        $ticket = Ticket::where('ticket_number', $ticketNumber)->firstOrFail();
        $this->authorizeTicketAccess($ticket);
        $validated = $request->validate(['note' => ['required', 'string', 'max:2000']]);

        TicketInternalNote::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => Auth::id(),
            'note' => $validated['note'],
        ]);

        return redirect()->route('care.admin.ticket', $ticket->ticket_number)
            ->with('success', 'Catatan internal berhasil disimpan.');
    }

    public function syncElearning()
    {
        \Illuminate\Support\Facades\Artisan::call('care:migrate-legacy');
        return redirect()->route('care.admin.dashboard')
            ->with('success', 'Sinkronisasi data pengaduan dari E-Learning & Program selesai dijalankan.');
    }

    public function testEmail(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403, 'Menu pengujian hanya tersedia untuk Super Admin.');

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $subject = !empty($validated['subject']) ? $validated['subject'] : '[UJI COBA] Koneksi Email CARE Melayani IHI';
        $body = !empty($validated['message']) ? $validated['message'] : "Halo,\n\nIni adalah pesan uji coba pengiriman Email dari CARE Melayani Institut Hijau Indonesia.\nWaktu Server (WIB): " . now()->format('d M Y H:i:s') . ' WIB';

        try {
            \Illuminate\Support\Facades\Mail::raw($body, function ($mail) use ($validated, $subject) {
                $mail->to($validated['email'])->subject($subject);
            });

            \App\Models\CareAuditLog::create([
                'actor_id' => $user->id,
                'action' => 'care.test_email',
                'target_type' => 'system',
                'target_id' => $user->id,
                'details_json' => ['to' => $validated['email'], 'subject' => $subject],
                'created_at' => now(),
            ]);

            $activeMailer = (string) config('mail.default');
            if ($activeMailer === 'log' && !app()->runningUnitTests()) {
                return redirect()->route('care.admin.dashboard')
                    ->with('error', 'MAIL_MAILER di .env server masih "log" (email hanya tercatat di log, belum terkirim via SMTP). Ubah ke MAIL_MAILER=smtp lalu jalankan php artisan config:cache.');
            }

            return redirect()->route('care.admin.dashboard')
                ->with('success', 'Pengujian Email (' . strtoupper($activeMailer) . ') berhasil dikirim ke ' . $validated['email'] . ' (' . now()->format('d M Y H:i:s') . ' WIB).');
        } catch (\Throwable $e) {
            return redirect()->route('care.admin.dashboard')
                ->with('error', 'Pengujian Email gagal: ' . $e->getMessage());
        }
    }

    public function testWhatsApp(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403, 'Menu pengujian hanya tersedia untuk Super Admin.');

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $body = !empty($validated['message']) ? $validated['message'] : "*[UJI COBA CARE Melayani IHI]*\nKoneksi WhatsApp Gateway aktif.\nWaktu Server: " . now()->format('d M Y H:i:s') . ' WIB';

        if (app()->runningUnitTests()) {
            return redirect()->route('care.admin.dashboard')
                ->with('success', 'Pengujian WhatsApp berhasil disimulasikan ke ' . $validated['phone'] . '.');
        }

        $token = (string) config('services.fonnte.token', '');
        if ($token === '') {
            return redirect()->route('care.admin.dashboard')
                ->with('error', 'Pengujian WhatsApp gagal: FONNTE_TOKEN belum diisi di .env server.');
        }

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(8)
                ->withHeaders(['Authorization' => $token])
                ->post((string) config('services.fonnte.endpoint', 'https://api.fonnte.com/send'), [
                    'target' => $validated['phone'],
                    'message' => $body,
                ]);

            if ($resp->successful() && ($resp->json('status') !== false)) {
                \App\Models\CareAuditLog::create([
                    'actor_id' => $user->id,
                    'action' => 'care.test_whatsapp',
                    'target_type' => 'system',
                    'target_id' => $user->id,
                    'details_json' => ['to' => $validated['phone']],
                    'created_at' => now(),
                ]);

                return redirect()->route('care.admin.dashboard')
                    ->with('success', 'Pengujian WhatsApp berhasil dikirim ke ' . $validated['phone'] . ' (' . now()->format('d M Y H:i:s') . ' WIB).');
            }

            return redirect()->route('care.admin.dashboard')
                ->with('error', 'Pengujian WhatsApp ditolak gateway: ' . ($resp->json('reason') ?? $resp->body()));
        } catch (\Throwable $e) {
            return redirect()->route('care.admin.dashboard')
                ->with('error', 'Pengujian WhatsApp gagal: ' . $e->getMessage());
        }
    }
}
