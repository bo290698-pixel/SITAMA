<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(\App\Core\Authorization\Role::class, 'role_user');
    }

    public function isSuperadmin(): bool
    {
        return $this->roles->contains('is_superadmin', true);
    }

    public function hasRole(string ...$slugs): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        return $this->roles->pluck('slug')->intersect($slugs)->isNotEmpty();
    }

    /**
     * PRD §5.4: status akun diperiksa pada setiap autentikasi.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }
}
