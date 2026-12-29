<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    /** Works in the Data Hub only, never in the admin. */
    public const PRICE_COLLECTOR = 'price_collector';

    private const HUB_ROLES = ['super_admin', 'editor', self::PRICE_COLLECTOR];

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'hub') {
            return $this->hasAnyRole(self::HUB_ROLES);
        }

        // Someone who also has another role keeps the admin.
        $roles = $this->getRoleNames();

        return $roles->isEmpty() || $roles->contains(fn (string $role): bool => $role !== self::PRICE_COLLECTOR);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
        ];
    }
}
