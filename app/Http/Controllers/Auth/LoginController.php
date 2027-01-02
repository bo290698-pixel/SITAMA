<?php

namespace App\Http\Controllers\Auth;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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
        if (! config('auth.methods.password')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login menggunakan email dan kata sandi sedang dinonaktifkan.',
            ]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:1', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($credentials['email']));

        $this->ensureNotThrottled($request, $email);

        if (! str_ends_with($email, '@stitmadani.ac.id')) {
            RateLimiter::hit($this->throttleKey($request, $email), 900);
            RateLimiter::hit($this->ipThrottleKey($request), 900);

            Audit::log('auth.login.failed', properties: ['email' => $email]);

            throw ValidationException::withMessages([
                'email' => 'Anda tidak dapat login',
            ]);
        }

        $remember = false;

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password'], 'is_active' => true], $remember)) {
            RateLimiter::hit($this->throttleKey($request, $email), 900);
            RateLimiter::hit($this->ipThrottleKey($request), 900);

            Audit::log('auth.login.failed', properties: ['email' => $email]);

            throw ValidationException::withMessages([
                'email' => 'Username atau password salah',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request, $email));
        RateLimiter::clear($this->ipThrottleKey($request));

        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        Audit::log('auth.login', subject: $user);

        return redirect()->intended(route('portal'));
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! config('auth.methods.google')) {
            return $this->googleFailedResponse('disabled');
        }

        $clientId = (string) config('services.google.client_id');
        $clientSecret = (string) config('services.google.client_secret');
        $redirectUri = $this->resolveGoogleRedirectUri($request);

        if ($clientId === '' || $clientSecret === '') {
            return $this->googleFailedResponse('missing_credentials');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if (! config('auth.methods.google')) {
            return $this->googleFailedResponse('disabled');
        }

        $expectedState = $request->session()->pull('google_oauth_state');
        if (! $expectedState || ! hash_equals((string) $expectedState, (string) $request->query('state'))) {
            return $this->googleFailedResponse('invalid_state');
        }

        $code = (string) $request->query('code');
        if ($code === '') {
            return $this->googleFailedResponse('missing_code');
        }

        $redirectUri = $this->resolveGoogleRedirectUri($request);

        $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = $tokenRes->json('access_token');
        if (! $tokenRes->ok() || ! $accessToken) {
            return $this->googleFailedResponse('token_failed', ['status' => $tokenRes->status()]);
        }

        $infoRes = Http::withToken($accessToken)->timeout(15)->get('https://www.googleapis.com/oauth2/v2/userinfo');
        if (! $infoRes->ok()) {
            return $this->googleFailedResponse('userinfo_failed', ['status' => $infoRes->status()]);
        }

        $googleId = (string) $infoRes->json('id');
        $email = strtolower(trim((string) $infoRes->json('email')));
        $verified = (bool) $infoRes->json('verified_email', true);

        if ($googleId === '' || $email === '' || ! $verified || ! str_ends_with($email, '@stitmadani.ac.id')) {
            return $this->googleFailedResponse('invalid_email_or_domain', ['email' => $email]);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->isActive() || (! empty($user->google_id) && $user->google_id !== $googleId)) {
            return $this->googleFailedResponse('user_rejected', ['email' => $email], $user);
        }

        $updates = ['last_login_at' => now()];
        if (empty($user->google_id)) {
            $updates['google_id'] = $googleId;
        }
        $user->forceFill($updates)->save();

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());

        Audit::log('auth.login.google', subject: $user);

        return redirect()->intended(route('portal'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::log('auth.logout', subject: $request->user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withoutCookie('SDM_SESSION_ID')
            ->withoutCookie('KEU_SESSION_ID');
    }

    private function resolveGoogleRedirectUri(Request $request): string
    {
        $configured = trim((string) config('services.google.redirect'));
        if ($configured !== '' && parse_url($configured, PHP_URL_HOST) === $request->getHost()) {
            return $configured;
        }

        return route('login.google.callback');
    }

    private function googleFailedResponse(string $reason = 'unknown', array $extra = [], ?User $user = null): RedirectResponse
    {
        Audit::log('auth.login.google_failed', subject: $user, properties: ['reason' => $reason] + $extra);

        return redirect()->route('login')->withErrors([
            'email' => 'Anda tidak dapat login',
        ]);
    }

    private function ensureNotThrottled(Request $request, string $email): void
    {
        $keys = [
            $this->throttleKey($request, $email),
            $this->ipThrottleKey($request),
        ];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $seconds = RateLimiter::availableIn($key);
                $minutes = (int) ceil($seconds / 60);

                throw ValidationException::withMessages([
                    'email' => "Terlalu banyak percobaan login (maksimal 5x). Coba lagi dalam {$minutes} menit ({$seconds} detik).",
                ]);
            }
        }
    }

    private function throttleKey(Request $request, string $email): string
    {
        return 'login:' . strtolower(trim($email)) . '|' . $request->ip();
    }

    private function ipThrottleKey(Request $request): string
    {
        return 'login:ip|' . $request->ip();
    }
}
