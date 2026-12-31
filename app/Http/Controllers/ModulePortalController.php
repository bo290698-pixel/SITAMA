<?php

namespace App\Http\Controllers;

use App\Core\Audit\Audit;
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

        if ($prevModule = session()->pull('active_module')) {
            Audit::log('module.exit', subject: $user, properties: [
                'module' => $prevModule,
            ], moduleSlug: $prevModule);
        }

        $modules = Modules::accessibleFor($user);

        // Role pengguna dikelompokkan per modul untuk halaman pemilihan modul & peran
        $rolesByModule = [];
        foreach ($user->roles as $role) {
            $rolesByModule[$role->module_slug][] = ['id' => $role->id, 'key' => $role->slug, 'name' => $role->name];
        }

        // Role asli dari sistem SDM legacy (sdm_users.role + is_superadmin).
        // Superadmin = peran global lintas modul, DISEMBUNYIKAN dari pilihan;
        // ia boleh masuk sebagai: Admin, Pegawai (user), atau Pimpinan (viewer).
        // Fallback sama dengan bridge: superadmin core memakai akun superadmin legacy.
        if (isset($modules['sdm'])) {
            $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
            $sdmRoles = $pdo->prepare('SELECT id, id_pegawai, role, is_superadmin FROM sdm_users WHERE email = ? LIMIT 1');
            $sdmRoles->execute([$user->email]);
            $legacy = $sdmRoles->fetch();

            if (!$legacy && $user->isSuperadmin()) {
                $sdmRoles = $pdo->prepare('SELECT id, id_pegawai, role, is_superadmin FROM sdm_users WHERE is_superadmin = 1 ORDER BY id LIMIT 1');
                $sdmRoles->execute();
                $legacy = $sdmRoles->fetch();
            }

            if (!$legacy && $user->hasModuleRole('sdm')) {
                // Fallback jika user punya role core SDM (mis. email akun portal berbeda dengan email di sdm_users)
                $coreSdmChips = [];
                foreach ($user->roles->where('module_slug', 'sdm') as $cr) {
                    if ($cr->slug === 'sdm.admin') {
                        $coreSdmChips[] = 'admin';
                        $coreSdmChips[] = 'user';
                    } elseif ($cr->slug === 'sdm.pimpinan') {
                        $coreSdmChips[] = 'viewer';
                    } else {
                        $coreSdmChips[] = 'user';
                    }
                }
                $coreSdmChips = array_values(array_unique($coreSdmChips));
                if ($coreSdmChips !== []) {
                    $rolesByModule['sdm'] = array_map(
                        fn ($r) => ['key' => $r, 'name' => match ($r) {
                            'admin' => 'Admin', 'user' => 'Pegawai', 'viewer' => 'Pimpinan',
                            default => ucfirst($r),
                        }],
                        $coreSdmChips,
                    );
                }
            }

            if ($legacy) {
                $isSuper = (int) $legacy['is_superadmin'] === 1;
                $role = $legacy['role'];

                // Akses multi-modul yang di-set admin di modul SDM
                $assignments = [];
                if (!empty($legacy['id'])) {
                    $get = $pdo->prepare('SELECT module_slug, role FROM sdm_user_module_roles WHERE id_user = ?');
                    $get->execute([(int) $legacy['id']]);
                    foreach ($get->fetchAll() as $a) {
                        $assignments[$a['module_slug']][] = $a['role'];
                    }
                }

                // Chip per modul: SDM dari role bawaan + assignment; modul lain dari assignment
                foreach (['sdm' => true, 'keuangan' => false, 'sarpras' => false, 'kontroling' => false] as $mSlug => $isSdm) {
                    if ($mSlug !== 'sdm' && !isset($modules[$mSlug])) {
                        continue;
                    }

                    $chips = $assignments[$mSlug] ?? [];
                    if ($isSdm) {
                        if ($isSuper || $role === 'admin') {
                            array_unshift($chips, 'admin');
                        }
                        if ($isSuper || in_array($role, ['admin', 'user'], true)) {
                            $chips[] = 'user';
                        }
                        if ($isSuper || $role === 'viewer') {
                            $chips[] = 'viewer';
                        }
                    }

                    $chips = array_values(array_unique($chips));
                    if ($chips !== []) {
                        $rolesByModule[$mSlug] = array_map(
                            fn ($r) => ['key' => $r, 'name' => match ($r) {
                                'admin' => 'Admin', 'user' => 'Pegawai', 'viewer' => 'Pimpinan',
                                default => ucfirst($r),
                            }],
                            $chips,
                        );
                    }
                }

                // Modul lain yang diakses lewat assignment SDM: pastikan tampil di daftar
                foreach (array_keys($rolesByModule) as $mSlug) {
                    if ($mSlug === 'core' || isset($modules[$mSlug])) {
                        continue;
                    }
                    if ($extra = Modules::find($mSlug)) {
                        $modules[$mSlug] = $extra;
                    }
                }
            }
        }

        // Superadmin: tampilkan peran modul dari registry walau belum punya role spesifik
        $entriesByModule = [];
        foreach ($modules as $slug => $module) {
            $entriesByModule[$slug] = $module['entry'];

            if ($slug === 'cpanel' && $user->isSuperadmin()) {
                $rolesByModule[$slug] = [['key' => 'superadmin', 'name' => 'Superadmin']];
            } elseif ($slug === 'kontroling') {
                $rolesByModule[$slug] = [['key' => 'viewer', 'name' => 'Pimpinan']];
            } elseif ($slug === 'keuangan') {
                $keuChips = [];
                if ($user->isSuperadmin()) {
                    $keuChips = ['admin', 'user', 'viewer'];
                } else {
                    foreach ($user->roles->where('module_slug', 'keuangan') as $coreRole) {
                        if ($coreRole->slug === 'keuangan.admin' || $coreRole->slug === 'keu.admin') {
                            $keuChips[] = 'admin';
                        } elseif ($coreRole->slug === 'keuangan.pimpinan' || $coreRole->slug === 'keu.pimpinan') {
                            $keuChips[] = 'viewer';
                        } elseif ($coreRole->slug === 'keuangan.staff' || $coreRole->slug === 'keu.staff') {
                            $keuChips[] = 'user';
                        }
                    }
                    try {
                        $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
                        $kq = $keuPdo->prepare('SELECT role FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
                        $kq->execute([$user->email]);
                        $keuRow = $kq->fetch();
                        if ($keuRow) {
                            if ($keuRow['role'] === 'admin') {
                                $keuChips[] = 'admin';
                            } elseif ($keuRow['role'] === 'approver') {
                                $keuChips[] = 'viewer';
                            } else {
                                $keuChips[] = 'user';
                            }
                        }
                    } catch (\Throwable $e) {
                        // ignore
                    }
                    if ($keuChips === []) {
                        $keuChips = ['user'];
                    }
                }
                $keuChips = array_values(array_unique($keuChips));
                $rolesByModule['keuangan'] = array_map(
                    fn ($r) => ['key' => $r, 'name' => match ($r) {
                        'admin' => 'Admin', 'user' => 'Pegawai', 'viewer' => 'Pimpinan',
                        default => ucfirst($r),
                    }],
                    $keuChips,
                );
            } elseif ($slug === 'sarpras') {
                $sarprasChips = [];
                if ($user->isSuperadmin() || $user->hasRole('sarpras.admin')) {
                    $sarprasChips[] = ['key' => 'admin', 'name' => 'Admin'];
                }
                $sarprasChips[] = ['key' => 'user', 'name' => 'Pegawai'];
                $rolesByModule[$slug] = $sarprasChips;
            } elseif (empty($module['roles']) && empty($rolesByModule[$slug])) {
                // Modul dengan registry roles kosong = semua user internal masuk sebagai Admin
                $rolesByModule[$slug] = [['key' => 'admin', 'name' => 'Admin']];
            }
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

        session(['active_module' => $slug]);

        Audit::log('module.enter', subject: auth()->user(), properties: [
            'module' => $slug,
        ], moduleSlug: $slug);

        return redirect($module['entry']);
    }
}
