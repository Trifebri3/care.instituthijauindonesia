<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WaDivision;
use App\Models\WaOperator;
use App\Models\WaQueueTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_isolated_whatsapp_queue_bot_operator_relay_and_role_access(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin CARE',
            'email' => 'dti@instituthijauindonesia.or.id',
            'password' => bcrypt('secret'),
            'role' => 'super_admin',
        ]);

        $adminProgram = User::create([
            'name' => 'Admin Program 12',
            'email' => 'ap12@instituthijauindonesia.or.id',
            'password' => bcrypt('secret'),
            'role' => 'department_admin',
            'managed_program_ids' => [12],
        ]);

        $peserta = User::create([
            'name' => 'Sari Peserta',
            'email' => 'sari@example.com',
            'password' => bcrypt('secret'),
            'role' => 'requester',
        ]);

        // 1. Super Admin creates Division, 3 Subdivisions, and delegates Operator WA
        $this->actingAs($superAdmin)
            ->post(route('care.admin.whatsapp.divisions.store'), [
                'name' => 'Program Green Leadership',
                'description' => 'Layanan khusus peserta program',
                'program_id' => 12,
                'program_name' => 'Green Leadership',
                'requires_identity_verification' => '1',
            ])
            ->assertRedirect();

        $division = WaDivision::firstOrFail();

        foreach (['Pendaftaran', 'Jadwal & Materi', 'Sertifikat'] as $bidang) {
            $this->actingAs($superAdmin)->post(route('care.admin.whatsapp.subdivisions.store'), [
                'wa_division_id' => $division->id,
                'name' => $bidang,
            ])->assertRedirect();
        }

        $this->actingAs($superAdmin)->post(route('care.admin.whatsapp.operators.store'), [
            'wa_division_id' => $division->id,
            'name' => 'Operator Nadia',
            'phone' => '081234567890',
        ])->assertRedirect();

        $this->assertDatabaseHas('wa_operators', ['phone' => '6281234567890']);

        // 2. User chats via Fonnte webhook
        $userPhone = '089988776655';
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone, 'message' => 'Halo', 'name' => 'Sari'])
            ->assertOk()
            ->assertJsonPath('status', 'menu_division');

        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone, 'message' => '1'])
            ->assertOk()
            ->assertJsonPath('status', 'menu_subdivision');

        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone, 'message' => '2'])
            ->assertOk()
            ->assertJsonPath('status', 'verify_identity');

        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone, 'message' => $peserta->email])
            ->assertOk()
            ->assertJsonPath('status', 'waiting_question');

        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone, 'message' => 'Kapan jadwal kelas minggu ini?'])
            ->assertOk()
            ->assertJsonPath('status', 'queued');

        $ticket = WaQueueTicket::firstOrFail();
        $this->assertSame(1, $ticket->queue_number);
        $this->assertSame('Sari Peserta', $ticket->verified_name);

        // 3. Operator calls next queue via WA command #NEXT
        $this->postJson('/api/whatsapp/webhook', ['sender' => '6281234567890', 'message' => '#NEXT'])
            ->assertOk()
            ->assertJsonPath('status', 'operator_serving_next');

        $this->assertSame('serving', $ticket->fresh()->state);

        // 4. Operator replies via WA and it logs as operator message
        $this->postJson('/api/whatsapp/webhook', ['sender' => '6281234567890', 'message' => 'Kelas dimulai Sabtu jam 09.00 WIB ya.'])
            ->assertOk()
            ->assertJsonPath('status', 'operator_replied');

        $this->assertDatabaseHas('wa_chat_logs', [
            'wa_queue_ticket_id' => $ticket->id,
            'sender_type' => 'operator',
            'message' => 'Kelas dimulai Sabtu jam 09.00 WIB ya.',
        ]);

        // 5. Closing requires final comment
        $this->postJson('/api/whatsapp/webhook', ['sender' => '6281234567890', 'message' => '#SELESAI'])
            ->assertOk()
            ->assertJsonPath('status', 'operator_missing_comment');

        $this->postJson('/api/whatsapp/webhook', ['sender' => '6281234567890', 'message' => '#SELESAI Pertanyaan jadwal sudah dijelaskan.'])
            ->assertOk()
            ->assertJsonPath('status', 'operator_closed');

        $this->assertSame('closed', $ticket->fresh()->state);
        $this->assertSame('Pertanyaan jadwal sudah dijelaskan.', $ticket->fresh()->closing_comment);

        // 6. Admin Program 12 can view WhatsApp queue & chat logs for Program 12
        $this->actingAs($adminProgram)
            ->get(route('care.admin.whatsapp.index'))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Kelas dimulai Sabtu jam 09.00 WIB ya.');

        // 7. Operator can also reply directly to a queued ticket WITHOUT typing #NEXT first
        $userPhone2 = '089911223344';
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone2, 'message' => 'Halo'])->assertOk();
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone2, 'message' => '1'])->assertOk();
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone2, 'message' => '1'])->assertOk();
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone2, 'message' => 'LEWATI'])->assertOk();
        $this->postJson('/api/whatsapp/webhook', ['sender' => $userPhone2, 'message' => 'Login error'])->assertOk();

        $this->postJson('/api/whatsapp/webhook', ['sender' => '6281234567890', 'message' => 'Sudah di solve ya'])
            ->assertOk()
            ->assertJsonPath('status', 'operator_replied');

        $this->assertDatabaseHas('wa_chat_logs', [
            'sender_type' => 'operator',
            'message' => 'Sudah di solve ya',
        ]);
    }
}
