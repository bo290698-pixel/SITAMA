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
        $modules = Modules::accessibleFor(auth()->user());

        return view('portal.modules', ['modules' => $modules]);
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
