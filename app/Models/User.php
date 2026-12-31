<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** What each level is called, and what it says it may do. */
    public const ROLES = [
        'owner' => ['Owner', 'Everything, including booking setup, backups and accounts'],
        'bookings' => ['Bookings assistant', 'Appointments and client bookings only'],
        'editor' => ['Website editor', 'Pages, articles, pictures and menus only; no client information'],
    ];

    /** The areas of the admin that each level below owner can open. */
    private const AREAS = ['bookings' => ['appointments'], 'editor' => ['content']];

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function allows(string $area): bool
    {
        return $this->isOwner() || in_array($area, self::AREAS[$this->role] ?? [], true);
    }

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
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
