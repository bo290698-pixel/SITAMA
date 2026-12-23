<?php

namespace App\Http\Middleware;

use App\Core\Audit\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cek permission granular: ->middleware('perm:sdm.pegawai.create')
 * Superadmin lolos selalu. Permission dicek di server (PRD §10.3).
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permissionSlug): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            abort(403, 'Akun tidak aktif atau belum login.');
        }

        if (! $user->hasPermission($permissionSlug)) {
            Audit::log('access.denied', subject: null, properties: [
                'permission' => $permissionSlug,
                'path' => $request->path(),
            ]);

            abort(403, 'Anda tidak memiliki izin untuk aksi ini.');
        }

        return $next($request);
    }
}
