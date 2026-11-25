<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;

#[Hidden(['password', 'shareable_password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'team_id',
    ];

    protected $hidden = [
        'password',
        'shareable_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function shareablePassword(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): ?string => $value === null ? null : Crypt::decryptString($value),
            set: static fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($value),
        );
    }

    protected static function booted(): void
    {
        static::saving(static function (User $user): void {
            if ($user->isDirty('password') && ! $user->isDirty('shareable_password')) {
                $user->shareable_password = null;
            }
        });
    }

    public function hasShareablePassword(): bool
    {
        return filled($this->getRawOriginal('shareable_password'));
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOrganizer(): bool
    {
        return $this->role === 'organizer';
    }

    public function isTeamManager(): bool
    {
        return $this->role === 'team_manager';
    }

    public function isOperator(): bool
    {
        return $this->isAdmin() || $this->isOrganizer();
    }

    public function accountLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrador',
            'organizer' => 'Mesa de control',
            default => $this->team?->short_name ?? 'Equipo',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrador',
            'organizer' => 'Mesa de control',
            default => 'Delegado de equipo',
        };
    }

    public function canManageTeam(int $teamId): bool
    {
        if ($this->isOperator()) {
            return true;
        }

        return $this->isTeamManager() && (int) $this->team_id === $teamId;
    }

    public function canViewPrivateTeam(int $teamId): bool
    {
        return $this->isOperator() || $this->canManageTeam($teamId);
    }
}
