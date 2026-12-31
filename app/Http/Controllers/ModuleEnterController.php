<?php

namespace App\Http\Controllers;

use App\Core\Audit\Audit;
use App\Core\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Masuk modul dengan peran terpilih (dari halaman portal).
 * Peran disimpan di sesi dan dibaca jembatan modul (mis. SdmBridgeController).
 */
class ModuleEnterController extends Controller
{
    public function enter(Request $request, string $slug): RedirectResponse
    {
        $module = Modules::find($slug);
        abort_unless($module && ($module['enabled'] ?? false), 404);

        $user = $request->user();
        $accessible = Modules::accessibleFor($user);
        abort_unless(array_key_exists($slug, $accessible), 403, 'Anda tidak memiliki akses ke modul ini.');

        $role = $request->query('role');
        if ($role !== null && $role !== '') {
            // Validasi ringan: hanya huruf/titik agar aman disimpan sesi
            abort_unless(preg_match('/^[a-z_.]{1,32}$/', $role), 422, 'Peran tidak valid.');

            if ($slug === 'sdm') {
                // Normalisasi role slug core (sdm.admin / sdm.staff / sdm.pimpinan) ke peran legacy
                $role = match ($role) {
                    'sdm.admin' => 'admin',
                    'sdm.staff' => 'user',
                    'sdm.pimpinan' => 'viewer',
                    default => $role,
                };

                // Validasi peran SDM: superadmin core bebas; akun lain sesuai core roles,
                // sdm_users, atau sdm_user_module_roles
                $allowed = false;
                if ($user->isSuperadmin()) {
                    $allowed = true;
                } else {
                    foreach ($user->roles->where('module_slug', 'sdm') as $coreRole) {
                        if ($coreRole->slug === 'sdm.admin' && in_array($role, ['admin', 'user'], true)) {
                            $allowed = true;
                        } elseif ($coreRole->slug === 'sdm.staff' && $role === 'user') {
                            $allowed = true;
                        } elseif ($coreRole->slug === 'sdm.pimpinan' && $role === 'viewer') {
                            $allowed = true;
                        }
                    }

                    $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
                    if (!$allowed) {
                        $q = $pdo->prepare(
                            'SELECT u.role, u.is_superadmin FROM sdm_users u
                             WHERE u.email = ? LIMIT 1'
                        );
                        $q->execute([$user->email]);
                        $base = $q->fetch();

                        if ($base) {
                            $allowed = ((int) $base['is_superadmin'] === 1)
                                || $base['role'] === $role
                                || ($base['role'] === 'admin' && $role === 'user');
                        }
                    }

                    if (!$allowed) {
                        $a = $pdo->prepare(
                            'SELECT COUNT(*) FROM sdm_user_module_roles r
                             JOIN sdm_users u ON u.id = r.id_user
                             WHERE u.email = ? AND r.module_slug = ? AND r.role = ?'
                        );
                        $a->execute([$user->email, 'sdm', $role]);
                        $allowed = (int) $a->fetchColumn() > 0;
                    }
                }

                abort_unless($allowed, 403, 'Peran ini tidak tersedia untuk akun Anda.');
            } elseif ($slug === 'keuangan') {
                if (! in_array($role, ['admin', 'user', 'viewer'], true)) {
                    $role = 'user';
                }
                if (! $user->isSuperadmin()) {
                    $allowed = false;
                    foreach ($user->roles->where('module_slug', 'keuangan') as $coreRole) {
                        if (($coreRole->slug === 'keuangan.admin' || $coreRole->slug === 'keu.admin') && in_array($role, ['admin', 'user'], true)) {
                            $allowed = true;
                        } elseif (($coreRole->slug === 'keuangan.pimpinan' || $coreRole->slug === 'keu.pimpinan') && $role === 'viewer') {
                            $allowed = true;
                        } elseif (($coreRole->slug === 'keuangan.staff' || $coreRole->slug === 'keu.staff') && $role === 'user') {
                            $allowed = true;
                        }
                    }
                    if (! $allowed) {
                        try {
                            $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
                            $kq = $keuPdo->prepare('SELECT role FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
                            $kq->execute([$user->email]);
                            $keuRow = $kq->fetch();
                            if ($keuRow) {
                                $allowed = ($keuRow['role'] === 'admin' && in_array($role, ['admin', 'user'], true))
                                    || ($keuRow['role'] === 'approver' && in_array($role, ['viewer', 'user'], true))
                                    || ($keuRow['role'] === 'pengaju' && $role === 'user');
                            }
                        } catch (\Throwable $e) {
                            // fallback
                        }
                    }
                    if (! $allowed) {
                        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
                        $a = $pdo->prepare(
                            'SELECT COUNT(*) FROM sdm_user_module_roles r
                             JOIN sdm_users u ON u.id = r.id_user
                             WHERE u.email = ? AND r.module_slug = ? AND r.role = ?'
                        );
                        $a->execute([$user->email, 'keuangan', $role]);
                        $allowed = (int) $a->fetchColumn() > 0 || $user->hasModuleRole('keuangan');
                    }
                    abort_unless($allowed, 403, 'Peran ini tidak tersedia untuk akun Anda.');
                }
            } elseif ($slug === 'kontroling') {
                $role = 'viewer';
                if (! $user->isSuperadmin()) {
                    $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
                    $a = $pdo->prepare(
                        'SELECT COUNT(*) FROM sdm_user_module_roles r
                         JOIN sdm_users u ON u.id = r.id_user
                         WHERE u.email = ? AND r.module_slug = ?'
                    );
                    $a->execute([$user->email, 'kontroling']);
                    $hasAssignment = (int) $a->fetchColumn() > 0;
                    abort_unless($hasAssignment || $user->hasModuleRole('kontroling'),
                        403, 'Peran ini tidak tersedia untuk akun Anda.');
                }
            } elseif ($slug === 'sarpras') {
                if ($role === 'admin' && ! $user->isSuperadmin() && ! $user->hasRole('sarpras.admin')) {
                    abort(403, 'Peran Admin Sarpras tidak tersedia untuk akun Anda.');
                }
                if (! in_array($role, ['admin', 'user'], true)) {
                    $role = 'user';
                }
            } elseif (empty($module['roles'])) {
                // Registry roles kosong: semua user internal = admin di modul ini
                if ($role !== 'admin') {
                    $role = 'admin';
                }
            } elseif (!$user->isSuperadmin()) {
                // Modul lain: perlu assignment di sdm_user_module_roles ATAU role core
                $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
                $a = $pdo->prepare(
                    'SELECT COUNT(*) FROM sdm_user_module_roles r
                     JOIN sdm_users u ON u.id = r.id_user
                     JOIN users c ON c.email = u.email
                     WHERE c.id = ? AND r.module_slug = ?'
                );
                $a->execute([$user->id, $slug]);
                $hasAssignment = (int) $a->fetchColumn() > 0;

                abort_unless($hasAssignment || $user->hasModuleRole($slug),
                    403, 'Peran ini tidak tersedia untuk akun Anda.');
            }

            session(['module_role_' . $slug => $role]);
        }

        session(['active_module' => $slug]);

        Audit::log('module.enter', subject: $user, properties: [
            'module' => $slug,
            'role' => $role ?: 'default',
        ], moduleSlug: $slug);

        return redirect()->to($module['entry']);
    }
}
