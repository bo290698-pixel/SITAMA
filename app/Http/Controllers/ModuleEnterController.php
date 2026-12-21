<?php

namespace App\Http\Controllers;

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

            $sessionKey = 'module_role_' . $slug;
            if ($slug === 'sdm' && $role !== 'admin') {
                // Superadmin core punya semua peran; non-superadmin hanya perannya sendiri
                abort_unless($user->isSuperadmin() || $user->hasRole($role === 'user' ? 'sdm.staff' : 'sdm.admin'),
                    403, 'Peran ini tidak tersedia untuk akun Anda.');
            }

            session([$sessionKey => $role]);
        }

        return redirect()->to($module['entry']);
    }
}
