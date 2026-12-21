<?php

namespace App\Http\Controllers;

use App\Core\Support\Modules;

/**
 * Halaman pemilihan modul: user login -> pilih modul sesuai role -> masuk modul.
 * Hanya modul enabled + diizinkan yang tampil (bukan sekadar di-disable).
 */
class ModulePortalController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $modules = Modules::accessibleFor($user);

        // Role pengguna dikelompokkan per modul untuk halaman pemilihan modul & peran
        $rolesByModule = [];
        foreach ($user->roles as $role) {
            $rolesByModule[$role->module_slug][] = ['id' => $role->id, 'name' => $role->name];
        }

        // Role asli dari sistem SDM legacy (sdm_users.role + is_superadmin).
        // Superadmin = peran global lintas modul, DISEMBUNYIKAN dari pilihan;
        // ia boleh masuk sebagai: Admin, Pegawai (user), atau Pimpinan (viewer).
        // Fallback sama dengan bridge: superadmin core memakai akun superadmin legacy.
        if (isset($modules['sdm'])) {
            $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
            $sdmRoles = $pdo->prepare('SELECT role, is_superadmin FROM sdm_users WHERE email = ? LIMIT 1');
            $sdmRoles->execute([$user->email]);
            $legacy = $sdmRoles->fetch();

            if (!$legacy && $user->isSuperadmin()) {
                $sdmRoles = $pdo->prepare('SELECT role, is_superadmin FROM sdm_users WHERE is_superadmin = 1 ORDER BY id LIMIT 1');
                $sdmRoles->execute();
                $legacy = $sdmRoles->fetch();
            }

            $sdmRoleChips = [];
            if ($legacy) {
                $isSuper = (int) $legacy['is_superadmin'] === 1;
                $role = $legacy['role'];

                if ($isSuper || $role === 'admin') {
                    $sdmRoleChips[] = ['key' => 'admin', 'name' => 'Admin SDM'];
                }
                if ($isSuper || $role === 'admin' || $role === 'user') {
                    $sdmRoleChips[] = ['key' => 'user', 'name' => 'Pegawai SDM'];
                }
                if ($isSuper || $role === 'viewer') {
                    $sdmRoleChips[] = ['key' => 'viewer', 'name' => 'Pimpinan SDM'];
                }
            }

            $rolesByModule['sdm'] = array_merge(
                $rolesByModule['sdm'] ?? [],
                $sdmRoleChips,
            );
        }

        // Superadmin: tampilkan peran modul dari registry walau belum punya role spesifik
        $entriesByModule = [];
        foreach ($modules as $slug => $module) {
            $entriesByModule[$slug] = $module['entry'];
        }

        return view('portal.modules', [
            'modules' => $modules,
            'rolesByModule' => $rolesByModule,
            'entriesByModule' => $entriesByModule,
        ]);
    }

    public function show(string $slug)
    {
        $module = Modules::find($slug);

        abort_unless($module && ($module['enabled'] ?? false), 404);

        $accessible = Modules::accessibleFor(auth()->user());
        abort_unless(array_key_exists($slug, $accessible), 403, 'Anda tidak memiliki akses ke modul ini.');

        return redirect($module['entry']);
    }
}
