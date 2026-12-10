<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 40)->default('service_agent')->after('email');
            }
            if (!Schema::hasColumn('users', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable()->after('role')->index();
            }
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 40)->unique();
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('lead_user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('default_department_id')->nullable()->index();
            $table->string('default_priority', 20)->default('normal');
            $table->unsignedInteger('sla_first_response_minutes')->default(120);
            $table->unsignedInteger('sla_resolution_minutes')->default(1440);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('platform_slug', 40)->unique();
            $table->string('api_key_hash', 128);
            $table->string('api_key_prefix', 20)->nullable();
            $table->string('webhook_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('external_users', function (Blueprint $table) {
            $table->id();
            $table->string('platform_slug', 40);
            $table->string('external_id', 80);
            $table->string('name', 150);
            $table->string('email', 150)->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['platform_slug', 'external_id']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->string('source_platform', 40)->default('public')->index();
            $table->unsignedBigInteger('api_client_id')->nullable()->index();
            $table->unsignedBigInteger('external_user_id')->nullable()->index();
            $table->string('requester_name', 150);
            $table->string('requester_email', 150)->nullable()->index();
            $table->string('requester_phone', 40)->nullable();
            $table->unsignedBigInteger('service_category_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->unsignedBigInteger('assigned_to_user_id')->nullable()->index();
            $table->string('subject', 220);
            $table->text('description');
            $table->json('context_json')->nullable();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('status', 30)->default('new')->index();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('dedup_hash', 64)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->string('sender_type', 20)->default('user'); // user, agent, system
            $table->string('sender_name', 150)->nullable();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('channel', 30)->default('web'); // web, api, whatsapp, email
            $table->text('body');
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('ticket_internal_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->unsignedBigInteger('changed_by_user_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->unsignedBigInteger('message_id')->nullable();
            $table->string('file_path', 255);
            $table->string('original_name', 200);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('ticket_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->unique();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->boolean('confirmed_resolved')->default(true);
            $table->timestamps();
        });

        Schema::create('care_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('action', 80)->index();
            $table->string('target_type', 60)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('details_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_audit_logs');
        Schema::dropIfExists('ticket_feedbacks');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_status_histories');
        Schema::dropIfExists('ticket_internal_notes');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('external_users');
        Schema::dropIfExists('api_clients');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('departments');

        Schema::table('users', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('users', 'role')) {
                $cols[] = 'role';
            }
            if (Schema::hasColumn('users', 'department_id')) {
                $cols[] = 'department_id';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
