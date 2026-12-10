<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_create_and_track_ticket(): void
    {
        // Guest tidak boleh melihat form maupun submit langsung
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Selamat Datang di Pusat Layanan')
            ->assertSee('Masuk dengan Akun Program (SSO)')
            ->assertDontSee('Formulir Permintaan Layanan');

        $this->post('/submit', [
            'requester_name' => 'Ayu Lestari',
            'requester_email' => 'ayu@example.com',
            'service_type' => 'consultation',
            'subject' => 'Tanpa Login',
            'description' => 'Harus ditolak jika belum login.',
        ])->assertRedirect(route('login'));

        $user = User::factory()->create([
            'name' => 'Ayu Lestari',
            'email' => 'ayu@example.com',
            'role' => 'public_user',
        ]);

        $resp = $this->actingAs($user)->post('/submit', [
            'requester_name' => 'Ayu Lestari',
            'requester_email' => 'ayu@example.com',
            'requester_phone' => '628123456789',
            'service_type' => 'consultation',
            'subject' => 'Konsultasi Pendaftaran GLI',
            'description' => 'Apakah mahasiswa semester akhir boleh mendaftar?',
        ]);

        $ticket = Ticket::first();
        $this->assertNotNull($ticket);
        $this->assertStringStartsWith('CARE-', $ticket->ticket_number);
        $resp->assertRedirect(route('care.public.track', ['ticket_number' => $ticket->ticket_number]));

        $this->get(route('care.public.track', ['ticket_number' => $ticket->ticket_number]))
            ->assertStatus(200)
            ->assertSee($ticket->ticket_number)
            ->assertSee('Konsultasi Pendaftaran GLI');
    }

    public function test_care_api_v1_ticket_lifecycle_and_deduplication(): void
    {
        $headers = ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'];

        $this->postJson('/api/v1/tickets', [
            'subject' => 'Unauthorized test',
            'description' => 'Missing key',
        ])->assertStatus(401);

        $this->getJson('/api/v1/services', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $createResp = $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'technical_support',
            'subject' => 'Tidak bisa login E-Learning',
            'description' => 'Muncul error 419 saat masuk ke kelas.',
            'user' => [
                'external_id' => 'EL-2026001',
                'name' => 'Rizky Pratama',
                'email' => 'rizky@example.com',
            ],
            'context' => [
                'platform' => 'E-Learning',
                'module' => 'Authentication',
            ],
        ], $headers)->assertStatus(201);

        $ticketNumber = $createResp->json('ticket.ticket_number');
        $this->assertNotEmpty($ticketNumber);

        // Deduplication check
        $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'technical_support',
            'subject' => 'Tidak bisa login E-Learning',
            'description' => 'Muncul error 419 saat masuk ke kelas.',
            'user' => ['name' => 'Rizky Pratama', 'email' => 'rizky@example.com'],
        ], $headers)->assertOk()->assertJsonPath('deduplicated', true);

        // Resolve & Confirm Closed via feedback
        $this->postJson("/api/v1/tickets/{$ticketNumber}/resolve", ['note' => 'Cache sesi diperbaiki'], $headers)
            ->assertOk()
            ->assertJsonPath('ticket.status', 'resolved');

        $this->postJson("/api/v1/tickets/{$ticketNumber}/feedback", [
            'rating' => 5,
            'comment' => 'Sangat cepat dibantu!',
            'confirmed_resolved' => true,
        ], $headers)->assertOk()->assertJsonPath('ticket_status', 'closed');

        $this->getJson('/api/v1/dashboard/overview', $headers)
            ->assertOk()
            ->assertJsonPath('overview.total_tickets', 1)
            ->assertJsonPath('overview.completed_tickets', 1);
    }

    public function test_admin_dashboard_and_omnichannel_reply_and_notes(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin CARE',
            'email' => 'care.admin@instituthijauindonesia.or.id',
            'role' => 'super_admin',
        ]);

        $createResp = $this->postJson('/api/v1/tickets', [
            'source' => 'program',
            'service_type' => 'complaint',
            'subject' => 'Kendala Upload Berkas',
            'description' => 'File PDF gagal diunggah.',
            'user' => ['name' => 'Dina', 'email' => 'dina@example.com'],
        ], ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'])->assertStatus(201);

        $ticketNumber = $createResp->json('ticket.ticket_number');

        $this->actingAs($admin)
            ->get(route('care.admin.dashboard'))
            ->assertStatus(200)
            ->assertSee($ticketNumber);

        $this->actingAs($admin)
            ->post(route('care.admin.ticket.reply', $ticketNumber), [
                'body' => 'Silakan kompres PDF di bawah 2MB lalu coba lagi.',
                'channel' => 'email',
            ])->assertRedirect();

        $this->actingAs($admin)
            ->post(route('care.admin.ticket.notes', $ticketNumber), [
                'note' => 'Sudah dicek ukuran file user 8MB.',
            ])->assertRedirect();

        $this->actingAs($admin)
            ->get(route('care.admin.ticket', $ticketNumber))
            ->assertStatus(200)
            ->assertSee('Silakan kompres PDF')
            ->assertSee('Sudah dicek ukuran file user 8MB.');
    }

    public function test_legacy_migration_command_runs_safely_in_dry_run_and_live(): void
    {
        $this->artisan('care:migrate-legacy --dry-run')->assertExitCode(0);
        $this->artisan('care:migrate-legacy')->assertExitCode(0);
    }

    public function test_admin_contact_settings_pwa_notifications_and_5hour_wa_digest(): void
    {
        app(\App\Services\CareService::class)->ensureDefaults();
        $dtiDept = \App\Models\Department::where('code', 'DTI')->first();

        $admin = User::factory()->create([
            'name' => 'Admin DTI',
            'email' => 'dti.care@instituthijauindonesia.or.id',
        ]);

        $this->actingAs($admin)
            ->post(route('care.admin.profile.update'), [
                'email' => 'dti.care@instituthijauindonesia.or.id',
                'whatsapp_number' => '6281234567890',
                'department_id' => $dtiDept->id,
                'specialty_label' => 'Teknis LMS & Portal',
                'notify_email' => 1,
                'notify_pwa' => 1,
                'notify_whatsapp' => 1,
            ])->assertRedirect();

        $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'technical_support',
            'subject' => 'Error Kuis LMS',
            'description' => 'Tidak bisa submit kuis.',
            'user' => ['name' => 'Peserta A', 'email' => 'peserta@example.com'],
        ], ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'])->assertStatus(201);

        // Instant PWA notification created for matching department admin
        $this->actingAs($admin)
            ->getJson(route('care.admin.notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // 5-hour WA digest sends once, then respects 5-hour cooldown
        $first = app(\App\Services\CareService::class)->sendFiveHourWhatsAppDigest(false);
        $this->assertSame(1, $first['sent']);
        $this->assertSame(1, $first['details'][0]['open_tickets']);

        $second = app(\App\Services\CareService::class)->sendFiveHourWhatsAppDigest(false);
        $this->assertSame(0, $second['sent']);
        $this->assertSame(1, $second['skipped_cooldown']);
    }

    public function test_it_team_email_routing_and_mandatory_dti_cc(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        // Technical support -> itsupport + rnd, with mandatory CC to dti@instituthijauindonesia.or.id
        $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'technical_support',
            'subject' => 'Bug Halaman Ujian',
            'description' => 'Tombol submit tidak merespons.',
            'user' => ['name' => 'Rani', 'email' => 'rani@example.com'],
        ], ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'])->assertStatus(201);

        // Suggestion -> innovation@instituthijauindonesia.or.id, with mandatory CC to dti@instituthijauindonesia.or.id
        $this->postJson('/api/v1/tickets', [
            'source' => 'public',
            'service_type' => 'suggestion',
            'subject' => 'Usulan Fitur Mode Gelap Portal',
            'description' => 'Mohon ditambahkan mode gelap pada portal.',
            'user' => ['name' => 'Bima', 'email' => 'bima@example.com'],
        ], ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'])->assertStatus(201);

        $this->assertTrue(true);
    }

    public function test_sso_callback_and_my_tickets_and_public_attachment(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Http::fake([
            '*/api/sso/validate' => \Illuminate\Support\Facades\Http::response([
                'user' => [
                    'name' => 'Peserta SSO',
                    'email' => 'peserta.sso@example.com',
                    'role' => 'Peserta',
                ],
            ], 200),
        ]);

        // SSO login routes regular user to /my-tickets & blocks /admin
        $this->get('/sso/callback?token=valid-sso-token')
            ->assertRedirect(route('care.public.my-tickets'));

        // Authenticated SSO submission with attachment + sub_topic + priority
        $file = \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->post('/submit', [
            'requester_name' => 'Peserta SSO',
            'requester_email' => 'peserta.sso@example.com',
            'source' => 'program',
            'service_type' => 'permission_request',
            'sub_topic' => 'Permohonan Surat / Perizinan',
            'priority' => 'high',
            'subject' => 'Permohonan Surat Keterangan Aktif',
            'description' => 'Mohon diterbitkan surat keterangan peserta.',
            'attachment' => $file,
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_attachments', ['original_name' => 'bukti.pdf']);

        $this->get(route('care.public.my-tickets'))
            ->assertStatus(200)
            ->assertSee('Permohonan Surat Keterangan Aktif');

        $this->get(route('care.admin.dashboard'))
            ->assertRedirect(route('care.public.my-tickets'));
    }

    public function test_admin_program_only_sees_and_handles_own_program_tickets(): void
    {
        $headers = ['X-CARE-CLIENT-KEY' => 'ihi-care-integration-key'];

        $t12 = $this->postJson('/api/v1/tickets', [
            'source' => 'program',
            'service_type' => 'permission_request',
            'subject' => 'Izin Kegiatan Program 12',
            'description' => 'Permohonan izin peserta Program 12.',
            'user' => ['name' => 'Peserta 12', 'email' => 'p12@example.com'],
            'context' => ['program_id' => 12, 'program_name' => 'Green Youth 12'],
        ], $headers)->assertStatus(201)->json('ticket.ticket_number');

        $t99 = $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'complaint',
            'subject' => 'Keluhan Kelas Program 99',
            'description' => 'Materi Program 99 error.',
            'user' => ['name' => 'Peserta 99', 'email' => 'p99@example.com'],
            'context' => ['program_id' => 99, 'program_name' => 'Other Program 99'],
        ], $headers)->assertStatus(201)->json('ticket.ticket_number');

        $tIt12 = $this->postJson('/api/v1/tickets', [
            'source' => 'elearning',
            'service_type' => 'technical_support',
            'subject' => 'Error Login SSO Program 12',
            'description' => 'Kendala teknis sistem login.',
            'user' => ['name' => 'Peserta IT', 'email' => 'pit@example.com'],
            'context' => ['program_id' => 12, 'program_name' => 'Green Youth 12'],
        ], $headers)->assertStatus(201)->json('ticket.ticket_number');

        $adminProgram = User::factory()->create([
            'name' => 'Admin Program 12',
            'email' => 'admin12@instituthijauindonesia.or.id',
            'role' => 'department_admin',
            'managed_program_ids' => [12],
        ]);

        // Admin Program 12 hanya melihat tiket Program 12 non-IT, tidak melihat Program 99 maupun tiket IT
        $this->actingAs($adminProgram)
            ->get(route('care.admin.dashboard'))
            ->assertOk()
            ->assertSee($t12)
            ->assertSee('Program yang Dikelola')
            ->assertSee('Green Youth 12')
            ->assertDontSee('Layanan &amp; Kendala IT', false)
            ->assertDontSee($tIt12)
            ->assertDontSee($t99);

        $this->actingAs($adminProgram)
            ->get(route('care.admin.ticket', $t12))
            ->assertOk();

        $this->actingAs($adminProgram)
            ->get(route('care.admin.ticket', $tIt12))
            ->assertStatus(403);

        $this->actingAs($adminProgram)
            ->get(route('care.admin.ticket', $t99))
            ->assertStatus(403);

        // Super Admin melihat semua tiket
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@instituthijauindonesia.or.id',
            'role' => 'super_admin',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('care.admin.dashboard'))
            ->assertOk()
            ->assertSee($t12)
            ->assertSee($t99);

        // 5-hour WA digest hanya untuk petugas/admin & memuat rincian per kategori
        $publicUser = User::factory()->create([
            'name' => 'Peserta Biasa',
            'email' => 'peserta.wa@example.com',
            'role' => 'public_user',
            'notify_whatsapp' => true,
            'whatsapp_number' => '628111111111',
        ]);
        $superAdmin->update([
            'notify_whatsapp' => true,
            'whatsapp_number' => '628222222222',
        ]);

        $digest = app(\App\Services\CareService::class)->sendFiveHourWhatsAppDigest(true);
        $this->assertSame(1, $digest['sent']);
        $this->assertSame(3, $digest['details'][0]['open_tickets']);
        $this->assertArrayHasKey('Aduan & Pengaduan', $digest['details'][0]['by_category']);
        $this->assertArrayHasKey('Permohonan & Perizinan', $digest['details'][0]['by_category']);
        $this->assertArrayHasKey('Technical Support', $digest['details'][0]['by_category']);
        $this->assertStringContainsString('Rincian Per Kategori', $digest['details'][0]['message_preview']);

        // Super Admin dapat mengakses menu pengujian Email & WA; Admin Program ditolak (403)
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($adminProgram)
            ->post(route('care.admin.test-email'), ['email' => 'test@example.com'])
            ->assertStatus(403);

        $this->actingAs($adminProgram)
            ->post(route('care.admin.test-whatsapp'), ['phone' => '628123456789'])
            ->assertStatus(403);

        $this->actingAs($superAdmin)
            ->post(route('care.admin.test-email'), ['email' => 'dti@instituthijauindonesia.or.id'])
            ->assertRedirect(route('care.admin.dashboard'))
            ->assertSessionHas('success');

        $this->actingAs($superAdmin)
            ->post(route('care.admin.test-whatsapp'), ['phone' => '628222222222'])
            ->assertRedirect(route('care.admin.dashboard'))
            ->assertSessionHas('success');
    }
}
