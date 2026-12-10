<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'role', 'department_id', 'managed_program_ids',
    'whatsapp_number', 'specialty_label', 'notify_email', 'notify_pwa', 'notify_whatsapp', 'last_wa_digest_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'managed_program_ids' => 'array',
            'notify_email' => 'boolean',
            'notify_pwa' => 'boolean',
            'notify_whatsapp' => 'boolean',
            'last_wa_digest_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function getManagedProgramIds(): array
    {
        $ids = collect($this->managed_program_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        if (!empty($ids) || $this->role !== 'department_admin' || app()->runningUnitTests()) {
            return $ids;
        }

        try {
            $ids = \Illuminate\Support\Facades\DB::connection('program_mysql')
                ->table('users')
                ->join('program_manager', 'users.id', '=', 'program_manager.user_id')
                ->whereRaw('LOWER(users.email) = ?', [strtolower(trim((string) $this->email))])
                ->pluck('program_manager.program_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();

            if (!empty($ids)) {
                $this->forceFill(['managed_program_ids' => $ids])->saveQuietly();
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $ids;
    }
}
