<?php

namespace App\Http\Middleware;

use App\Core\Audit\Audit;
use App\Core\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Default tolak (PRD §10.1): route modul hanya boleh diakses bila modul
 * enabled dan user memiliki role yang ditetapkan untuk modul tsb.
 * Pemakaian: ->middleware('module:sdm')
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $moduleSlug): Response
    {
        $module = Modules::find($moduleSlug);

        if (! $module || ! ($module['enabled'] ?? false)) {
            abort(404); // modul nonaktif = tidak terdaftar, bukan 403
        }

        if (Modules::guard($moduleSlug) !== 'internal') {
            abort(404); // route guard internal tidak pernah melayani modul guard lain
        }

        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            abort(403, 'Akun tidak aktif atau belum login.');
        }

        $allowedRoles = $module['roles'] ?? [];

        if ($allowedRoles !== [] && ! $user->hasRole(...$allowedRoles) && ! $user->hasModuleRole($moduleSlug)) {
            $hasLegacyAssignment = false;
            if ($moduleSlug === 'keuangan') {
                try {
                    $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
                    $kq = $keuPdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND is_active = 1');
                    $kq->execute([$user->email]);
                    $hasLegacyAssignment = (int) $kq->fetchColumn() > 0;
                } catch (\Throwable $e) {
                    $hasLegacyAssignment = false;
                }
            }
            if (! $hasLegacyAssignment) {
                Audit::log('access.denied', subject: null, properties: [
                    'module' => $moduleSlug,
                    'path' => $request->path(),
                ]);

                abort(403, 'Anda tidak memiliki akses ke modul ini.');
            }
        }

        return $next($request);
    }
}
