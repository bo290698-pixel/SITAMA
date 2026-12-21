<?php

namespace App\Http\Controllers\Auth;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login internal (pegawai). PRD §10.2:
 * - rate limit per kredensial + IP
 * - pesan gagal tidak membocorkan apakah akun terdaftar
 * - status akun diperiksa tiap autentikasi
 * - session_regenerate_id setelah login
 */
class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $this->ensureNotThrottled($request, $credentials['email']);

        $remember = $request->boolean('remember');

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $remember)) {
            RateLimiter::hit($this->throttleKey($request, $credentials['email']), 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request, $credentials['email']));

        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        Audit::log('auth.login', subject: $user);

        return redirect()->intended(route('portal'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::log('auth.logout', subject: $request->user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function ensureNotThrottled(Request $request, string $email): void
    {
        $key = $this->throttleKey($request, $email);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }
    }

    private function throttleKey(Request $request, string $email): string
    {
        return 'login:' . strtolower($email) . '|' . $request->ip();
    }
}
