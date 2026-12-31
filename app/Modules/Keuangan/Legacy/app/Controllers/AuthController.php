<?php

namespace Controllers;

use Core\Controller;

class AuthController extends Controller
{
    public function index()
    {
        if (isset($_SESSION['user_id'])) {
            redirect('dashboard');
        }

        $data = [
            'judul' => 'Login - SIMAKU STITMA'
        ];

        $this->view('auth/login', $data);
    }

    public function login_post()
    {
        verify_csrf();

        $maxAttempts    = 5;
        $lockoutSeconds = 300;
        $lockoutUntil   = $_SESSION['login_lockout_until'] ?? 0;

        if ($lockoutUntil > time()) {
            $sisa = (int) ceil(($lockoutUntil - time()) / 60);
            $_SESSION['flash'] = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$sisa} menit.";
            redirect('auth');
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['flash'] = "Email dan Password wajib diisi.";
            redirect('auth');
        }

        $userModel = $this->model('UserModel');
        $user = $userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            unset($_SESSION['login_attempts'], $_SESSION['login_lockout_until']);
            $this->setSession($user);
            redirect('dashboard');
        }

        $attempts = ($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['login_attempts'] = $attempts;

        if ($attempts >= $maxAttempts) {
            $_SESSION['login_lockout_until'] = time() + $lockoutSeconds;
            $_SESSION['login_attempts'] = 0;
            error_log("Login diblokir sementara untuk IP " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . " (email: {$email})");
            $_SESSION['flash'] = "Terlalu banyak percobaan login gagal. Akun dikunci sementara selama 5 menit.";
        } else {
            $sisaPercobaan = $maxAttempts - $attempts;
            $_SESSION['flash'] = "Email atau Password salah. Sisa percobaan: {$sisaPercobaan}x.";
        }
        redirect('auth');
    }

    public function google_login()
    {
        $clientId    = $_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '';
        $redirectUri = $_ENV['GOOGLE_REDIRECT_URL'] ?? getenv('GOOGLE_REDIRECT_URL') ?: '';

        if (empty($clientId) || empty($redirectUri)) {
            error_log('Google Login gagal: GOOGLE_CLIENT_ID atau GOOGLE_REDIRECT_URL belum diisi di .env');
            $_SESSION['flash'] = 'Konfigurasi Google Login belum lengkap.';
            redirect('auth');
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;

        $params = [
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => 'email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ];

        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
        exit;
    }

    public function google_callback()
    {
        if (!empty($_GET['error'])) {
            error_log('Google OAuth error: ' . $_GET['error']);
            $_SESSION['flash'] = 'Login Google dibatalkan atau gagal.';
            redirect('auth');
        }

        $state        = $_GET['state'] ?? '';
        $sessionState = $_SESSION['google_oauth_state'] ?? '';
        unset($_SESSION['google_oauth_state']);

        if (empty($state) || empty($sessionState) || !hash_equals($sessionState, $state)) {
            error_log('Google OAuth error: Invalid state parameter.');
            $_SESSION['flash'] = 'Sesi login Google tidak valid. Silakan coba lagi.';
            redirect('auth');
        }

        $code = $_GET['code'] ?? '';
        if (empty($code)) {
            error_log('Google OAuth error: Authorization code tidak ditemukan.');
            $_SESSION['flash'] = 'Gagal menerima otorisasi dari Google.';
            redirect('auth');
        }

        $clientId     = $_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '';
        $clientSecret = $_ENV['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: '';
        $redirectUri  = $_ENV['GOOGLE_REDIRECT_URL'] ?? getenv('GOOGLE_REDIRECT_URL') ?: '';

        $tokenResponse = $this->httpRequest('https://oauth2.googleapis.com/token', [
            'code'          => $code,
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri'  => $redirectUri,
            'grant_type'    => 'authorization_code',
        ]);

        if (empty($tokenResponse['access_token'])) {
            error_log('Google OAuth token exchange gagal: ' . json_encode($tokenResponse));
            $_SESSION['flash'] = 'Gagal memverifikasi token Google.';
            redirect('auth');
        }

        $userInfo = $this->httpRequest(
            'https://www.googleapis.com/oauth2/v2/userinfo',
            null,
            ['Authorization: Bearer ' . $tokenResponse['access_token']]
        );

        $email = trim($userInfo['email'] ?? '');
        if (empty($email) || empty($userInfo['verified_email'])) {
            error_log('Google OAuth userinfo tidak valid: ' . json_encode($userInfo));
            $_SESSION['flash'] = 'Email Google tidak terverifikasi atau tidak ditemukan.';
            redirect('auth');
        }

        $userModel = $this->model('UserModel');
        $user      = $userModel->findByEmail($email);

        if ($user) {
            $this->setSession($user);
            redirect('dashboard');
        }

        error_log("Google Login ditolak: email {$email} belum terdaftar di database.");
        $_SESSION['flash'] = "Akun Google ({$email}) belum terdaftar di sistem SIMAKU.";
        redirect('auth');
    }

    private function httpRequest(string $url, ?array $postData = null, array $headers = []): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        if ($postData !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        if ($response === false) {
            error_log('Google OAuth cURL error: ' . curl_error($ch));
            curl_close($ch);
            return [];
        }

        curl_close($ch);
        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function login_mock()
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (strpos($host, 'localhost') === false && strpos($host, '127.0.0.1') === false) {
            http_response_code(403);
            die('Akses ditolak.');
        }

        $role = $_GET['role'] ?? 'kabag';
        $userModel = $this->model('UserModel');

        $emailMap = [
            'keuangan' => 'keuangan@stitmadani.ac.id',
            'ketua'    => 'ketua@stitmadani.ac.id',
            'kabag'    => 'kabag@stitmadani.ac.id'
        ];

        $targetEmail = $emailMap[$role] ?? 'kabag@stitmadani.ac.id';
        $user = $userModel->findByEmail($targetEmail);

        if ($user) {
            $this->setSession($user);
            $_SESSION['success'] = "Berhasil masuk sebagai " . ucfirst($role) . " (Database)";
        } else {
            $_SESSION['flash'] = "User untuk role tersebut tidak ditemukan di database.";
        }

        redirect('dashboard');
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        if (class_exists(\Illuminate\Support\Facades\Auth::class)) {
            \Illuminate\Support\Facades\Auth::guard('web')->logout();
            if (function_exists('request') && request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }
        }

        header('Location: /login');
        exit;
    }

    private function setSession($user)
    {
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['user_name']    = $user['nama_lengkap'];
        $_SESSION['user_email']   = $user['email'];
        $_SESSION['user_role']    = $user['role'];
        $_SESSION['user_unit']    = $user['unit_kerja_id'] ?? null;
        $_SESSION['unit_nama']    = $user['unit_nama'] ?? '';
        $_SESSION['unit_kode']    = $user['unit_kode'] ?? '';
        $_SESSION['user_jabatan'] = $user['jabatan'] ?? '';
        session_regenerate_id(true);
    }
}
