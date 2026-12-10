<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'whatsapp_number')) {
                $table->string('whatsapp_number', 30)->nullable()->after('department_id');
            }
            if (!Schema::hasColumn('users', 'specialty_label')) {
                $table->string('specialty_label', 120)->nullable()->after('whatsapp_number');
            }
            if (!Schema::hasColumn('users', 'notify_email')) {
                $table->boolean('notify_email')->default(true)->after('specialty_label');
            }
            if (!Schema::hasColumn('users', 'notify_pwa')) {
                $table->boolean('notify_pwa')->default(true)->after('notify_email');
            }
            if (!Schema::hasColumn('users', 'notify_whatsapp')) {
                $table->boolean('notify_whatsapp')->default(true)->after('notify_pwa');
            }
            if (!Schema::hasColumn('users', 'last_wa_digest_at')) {
                $table->timestamp('last_wa_digest_at')->nullable()->after('notify_whatsapp');
            }
        });

        Schema::create('care_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('ticket_id')->nullable()->index();
            $table->string('title', 180);
            $table->string('body', 500);
            $table->string('url', 255)->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_notifications');

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('users', 'whatsapp_number') ? 'whatsapp_number' : null,
                Schema::hasColumn('users', 'specialty_label') ? 'specialty_label' : null,
                Schema::hasColumn('users', 'notify_email') ? 'notify_email' : null,
                Schema::hasColumn('users', 'notify_pwa') ? 'notify_pwa' : null,
                Schema::hasColumn('users', 'notify_whatsapp') ? 'notify_whatsapp' : null,
                Schema::hasColumn('users', 'last_wa_digest_at') ? 'last_wa_digest_at' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
