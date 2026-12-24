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
        'id_pegawai',
        'name',
        'email',
        'password',
        'google_id',
        'is_superadmin',
        'role',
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
     * Cek apakah user memiliki role di suatu modul (berdasarkan prefix slug
     * atau module_slug), mis. 'sdm' cocok dengan 'sdm.admin' atau 'sdm.staff'.
     */
    public function hasModuleRole(string $moduleSlug): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        $prefix = $moduleSlug . '.';

        return $this->roles->contains(fn ($role) =>
            $role->module_slug === $moduleSlug || str_starts_with($role->slug, $prefix)
        );
    }

    /**
     * Cek permission granular (server-side, PRD §10.3).
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        return $this->roles->loadMissing('permissions')
            ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
            ->contains($permissionSlug);
    }

    /**
     * PRD §5.4: status akun diperiksa pada setiap autentikasi.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }
}
