<?php

namespace App\Core\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registry modul — sumber tunggal daftar modul, guard, dan status aktif/nonaktif.
 * Konfigurasi dasar ada di config/modules.php; override status aktif/nonaktif
 * disimpan di tabel module_states agar tetap aman saat config:cache aktif.
 */
class Modules
{
    /** @var array<string, array{enabled: bool, name: ?string, description: ?string}>|null */
    private static ?array $stateOverrides = null;

    /**
     * Semua modul terdaftar beserta status enabled dan metadata efektifnya.
     */
    public static function all(): array
    {
        $configured = config('modules.modules', []);
        $overrides = static::stateOverrides();

        foreach ($configured as $slug => &$module) {
            $ov = $overrides[$slug] ?? null;

            if ($slug === 'cpanel') {
                $module['enabled'] = true; // Control Panel wajib aktif
            } elseif ($ov !== null) {
                $module['enabled'] = $ov['enabled'];
            }

            if ($ov !== null) {
                if ($ov['name'] !== null && $ov['name'] !== '') {
                    $module['name'] = $ov['name'];
                }
                if ($ov['description'] !== null) {
                    $module['description'] = $ov['description'];
                }
                if ($ov['connected_module'] !== null) {
                    $module['connected_module'] = $ov['connected_module'];
                }
            }
        }
        unset($module);

        return $configured;
    }

    /**
     * Daftar modul yang aktif untuk guard internal (muncul di halaman pemilihan modul).
     */
    public static function enabled(): array
    {
        return collect(static::all())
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
        $roleModules = $user->roles->pluck('module_slug')->filter()->unique()->all();
        $isSuper = $user->roles->contains('is_superadmin', true);

        return collect(static::enabled())
            ->filter(function (array $module, string $slug) use ($roleSlugs, $roleModules, $isSuper) {
                if ($isSuper) {
                    return true;
                }

                $required = $module['roles'] ?? [];
                if (in_array($slug, $roleModules, true)) {
                    return true;
                }
                if ($required !== []) {
                    if (count(array_intersect($required, $roleSlugs)) > 0) {
                        return true;
                    }
                    if ($slug === 'keuangan') {
                        try {
                            $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
                            $kq = $keuPdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND is_active = 1');
                            $kq->execute([$user->email]);
                            return (int) $kq->fetchColumn() > 0;
                        } catch (\Throwable $e) {
                            return false;
                        }
                    }
                    return false;
                }

                // Default-deny: user wajib memiliki minimal 1 role di modul ini
                return in_array($slug, $roleModules, true);
            })
            ->all();
    }

    public static function find(string $slug): ?array
    {
        return static::all()[$slug] ?? null;
    }

    /**
     * Ubah status aktif/nonaktif modul secara persisten di database.
     */
    public static function setEnabled(string $slug, bool $enabled, ?int $userId = null): void
    {
        $exists = DB::table('module_states')->where('slug', $slug)->exists();
        if ($exists) {
            DB::table('module_states')->where('slug', $slug)->update([
                'enabled' => $enabled,
                'updated_by' => $userId,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('module_states')->insert([
                'slug' => $slug,
                'enabled' => $enabled,
                'updated_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        static::$stateOverrides = null;
    }

    /**
     * Ubah judul, deskripsi, dan modul terhubung secara persisten di database.
     */
    public static function updateMeta(
        string $slug,
        string $name,
        ?string $description,
        ?int $userId = null,
        ?string $connectedModule = null,
    ): void {
        $current = static::find($slug);
        $exists = DB::table('module_states')->where('slug', $slug)->exists();

        $data = [
            'name' => $name,
            'description' => $description,
            'updated_by' => $userId,
            'updated_at' => now(),
        ];
        if ($connectedModule !== null) {
            $data['connected_module'] = $connectedModule;
        }

        if ($exists) {
            DB::table('module_states')->where('slug', $slug)->update($data);
        } else {
            DB::table('module_states')->insert($data + [
                'slug' => $slug,
                'enabled' => (bool) ($current['enabled'] ?? true),
                'created_at' => now(),
            ]);
        }

        static::$stateOverrides = null;
    }

    public static function clearCache(): void
    {
        static::$stateOverrides = null;
    }

    /**
     * @return array<string, array{enabled: bool, name: ?string, description: ?string, connected_module: ?string}>
     */
    private static function stateOverrides(): array
    {
        if (static::$stateOverrides !== null) {
            return static::$stateOverrides;
        }

        try {
            if (! Schema::hasTable('module_states')) {
                return static::$stateOverrides = [];
            }

            $rows = DB::table('module_states')->get(['slug', 'enabled', 'name', 'description', 'connected_module']);
            $map = [];
            foreach ($rows as $r) {
                $map[$r->slug] = [
                    'enabled' => (bool) $r->enabled,
                    'name' => $r->name,
                    'description' => $r->description,
                    'connected_module' => $r->connected_module,
                ];
            }
            static::$stateOverrides = $map;
        } catch (\Throwable) {
            return [];
        }

        return static::$stateOverrides;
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
