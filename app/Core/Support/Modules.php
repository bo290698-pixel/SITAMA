<?php

namespace App\Core\Support;

use Illuminate\Support\Str;

/**
 * Registry modul — sumber tunggal daftar modul, guard, dan halaman publik.
 * Konfigurasi ada di config/modules.php; class ini hanya pembaca + helper.
 */
class Modules
{
    /**
     * Daftar modul yang aktif untuk guard internal (muncul di halaman pemilihan modul).
     */
    public static function enabled(): array
    {
        return collect(config('modules.modules', []))
            ->filter(fn (array $m) => $m['enabled'] ?? false)
            ->all();
    }

    /**
     * Modul yang boleh diakses user: enabled + punya role di modul tsb + is_superadmin.
     */
    public static function accessibleFor(?\Illuminate\Foundation\Auth\User $user): array
    {
        if (! $user) {
            return [];
        }

        $roleSlugs = $user->roles->pluck('slug')->all();
        $isSuper = $user->roles->contains('is_superadmin', true);

        return collect(static::enabled())
            ->filter(function (array $module) use ($roleSlugs, $isSuper) {
                if ($isSuper) {
                    return true;
                }

                $required = $module['roles'] ?? [];
                if ($required === []) {
                    return true; // modul tanpa aturan role: semua user internal
                }

                return count(array_intersect($required, $roleSlugs)) > 0;
            })
            ->all();
    }

    public static function find(string $slug): ?array
    {
        return config("modules.modules.{$slug}");
    }

    /**
     * Daftar permission milik modul (untuk seeding saat modul diaktifkan).
     */
    public static function permissions(string $slug): array
    {
        return static::find($slug)['permissions'] ?? [];
    }

    public static function guard(string $slug): string
    {
        return static::find($slug)['guard'] ?? 'internal';
    }
}
