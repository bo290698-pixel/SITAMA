<?php

namespace App\Http\Middleware;

use App\Core\Security\IpBlacklist;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockBlacklistedIp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (IpBlacklist::isBlocked($request->ip())) {
            abort(403, 'Akses ditolak. Alamat IP Anda sedang diblokir.');
        }

        return $next($request);
    }
}
