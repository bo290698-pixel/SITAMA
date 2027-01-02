<?php

namespace App\Http\Middleware;

use App\Core\Audit\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $now = time();
            $timeoutSeconds = max(60, ((int) config('session.lifetime', 30)) * 60);
            $lastActivity = (int) $request->session()->get('last_activity_at', 0);

            if ($lastActivity > 0 && ($now - $lastActivity) > $timeoutSeconds) {
                $user = $request->user();
                if ($user) {
                    Audit::log('auth.logout.idle', subject: $user);
                }

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sesi login telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
                    ], 401)
                        ->withoutCookie('SDM_SESSION_ID')
                        ->withoutCookie('KEU_SESSION_ID');
                }

                return redirect()->route('login')
                    ->withErrors(['email' => 'Sesi Anda berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.'])
                    ->withoutCookie('SDM_SESSION_ID')
                    ->withoutCookie('KEU_SESSION_ID');
            }

            $request->session()->put('last_activity_at', $now);
        }

        return $next($request);
    }
}
