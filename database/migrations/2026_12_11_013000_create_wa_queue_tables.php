<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('program_id')->nullable()->index();
            $table->string('program_name')->nullable();
            $table->boolean('requires_identity_verification')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wa_subdivisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wa_division_id')->constrained('wa_divisions')->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wa_operators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wa_division_id')->constrained('wa_divisions')->cascadeOnDelete();
            $table->foreignId('wa_subdivision_id')->nullable()->constrained('wa_subdivisions')->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name');
            $table->string('phone', 32)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wa_queue_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->unsignedInteger('queue_number')->nullable();
            $table->date('queue_date')->nullable()->index();
            $table->string('sender_phone', 32)->index();
            $table->string('sender_name')->nullable();
            $table->unsignedBigInteger('verified_user_id')->nullable();
            $table->string('verified_name')->nullable();
            $table->string('verified_email')->nullable();
            $table->string('verified_nip', 80)->nullable();
            $table->foreignId('wa_division_id')->nullable()->constrained('wa_divisions')->nullOnDelete();
            $table->foreignId('wa_subdivision_id')->nullable()->constrained('wa_subdivisions')->nullOnDelete();
            $table->string('state', 40)->default('menu_division')->index();
            $table->text('initial_question')->nullable();
            $table->foreignId('assigned_operator_id')->nullable()->constrained('wa_operators')->nullOnDelete();
            $table->string('assigned_operator_name')->nullable();
            $table->string('assigned_operator_phone', 32)->nullable();
            $table->text('closing_comment')->nullable();
            $table->timestamp('started_serving_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wa_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wa_queue_ticket_id')->constrained('wa_queue_tickets')->cascadeOnDelete();
            $table->string('sender_type', 20); // user, bot, operator, system
            $table->string('sender_phone', 32)->nullable();
            $table->string('sender_name')->nullable();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_chat_logs');
        Schema::dropIfExists('wa_queue_tickets');
        Schema::dropIfExists('wa_operators');
        Schema::dropIfExists('wa_subdivisions');
        Schema::dropIfExists('wa_divisions');
    }
};
