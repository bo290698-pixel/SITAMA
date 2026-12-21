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
