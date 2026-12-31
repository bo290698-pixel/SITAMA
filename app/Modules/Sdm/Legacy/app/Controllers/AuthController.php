<?php

namespace Controllers;

use Core\Controller;
use Models\SDMModel;

class AuthController extends Controller
{
    private $sdmModel;

    public function __construct()
    {
        $this->sdmModel = new SDMModel();
    }

    public function index()
    {
        // Jika sudah login, lempar ke dashboard
        if (isset($_SESSION['user_id'])) {
            legacy_redirect('dashboard');
        }

        $data = [
            'judul' => 'Login - Sistem SDM'
        ];

        $this->view('auth/login', $data);
    }

    public function login_post()
    {
        verify_csrf();

        // Rate limiting sederhana berbasis session (maks 5 kali gagal dalam 5 menit)
        $now = time();
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first_at' => $now];
        if (($now - $attempts['first_at']) > 300) {
            $attempts = ['count' => 0, 'first_at' => $now];
        }
        if ($attempts['count'] >= 5) {
            $waitMin = ceil((300 - ($now - $attempts['first_at'])) / 60);
            $_SESSION['flash'] = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$waitMin} menit.";
            legacy_redirect('auth');
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['flash'] = "Email dan Password wajib diisi.";
            legacy_redirect('auth');
        }

        $user = $this->sdmModel->getUserByEmailForLogin($email);

        if ($user) {
            // Verifikasi Password
            if (password_verify($password, $user['password'])) {
                unset($_SESSION['login_attempts']);
                $this->setSession($user);
                legacy_redirect('dashboard');
            }
        }

        $attempts['count']++;
        $_SESSION['login_attempts'] = $attempts;
        $_SESSION['flash'] = "Email atau Password salah.";
        legacy_redirect('auth');
    }

    private function getGoogleClient()
    {
        $client = new \Google\Client();
        $client->setClientId(\Core\Env::get('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(\Core\Env::get('GOOGLE_CLIENT_SECRET'));
        $client->setRedirectUri(\Core\Env::get('GOOGLE_REDIRECT_URL'));
        $client->addScope("email");
        $client->addScope("profile");
        return $client;
    }

    public function google_login()
    {
        $client = $this->getGoogleClient();
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;
        $client->setState($state);
        $authUrl = $client->createAuthUrl();
        header('Location: ' . filter_var($authUrl, FILTER_SANITIZE_URL));
        exit;
    }

    public function google_callback()
    {
        $client = $this->getGoogleClient();

        if (isset($_GET['code'])) {
            // Validasi OAuth2 state untuk mencegah Login CSRF
            $sessionState = $_SESSION['oauth_state'] ?? '';
            $getState = $_GET['state'] ?? '';
            unset($_SESSION['oauth_state']);
            if (empty($sessionState) || empty($getState) || !hash_equals($sessionState, $getState)) {
                $_SESSION['flash'] = "Sesi autentikasi Google tidak valid. Silakan coba lagi.";
                legacy_redirect('auth');
            }
            try {
                $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
                if (isset($token['error'])) {
                    throw new \Exception($token['error_description'] ?? 'Error fetching access token');
                }
                $client->setAccessToken($token);

                // Get social provider's user data
                $google_oauth = new \Google\Service\Oauth2($client);
                $google_account_info = $google_oauth->userinfo->get();
                $email = $google_account_info->email;
                $google_id = $google_account_info->id;

                // 1. Cek berdasarkan Google ID
                $user = $this->sdmModel->getPegawaiByGoogleId($google_id);
                
                if (!$user) {
                    // 2. Cek berdasarkan Email jika belum ada Google ID
                    $user = $this->sdmModel->getUserByEmailForLogin($email);
                    if ($user) {
                        // Update Google ID untuk login berikutnya
                        $this->sdmModel->updateGoogleId($user['id_pegawai'], $google_id);
                    }
                }

                if ($user) {
                    $this->setSession($user);
                    legacy_redirect('dashboard');
                } else {
                    $_SESSION['flash'] = "Email Google ($email) tidak terdaftar di Sistem SDM.";
                    legacy_redirect('auth');
                }

            } catch (\Exception $e) {
                $_SESSION['flash'] = "Google Auth Error: " . $e->getMessage();
                legacy_redirect('auth');
            }
        } else {
            legacy_redirect('auth');
        }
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
        $_SESSION['user_id'] = $user['id_pegawai'];
        $_SESSION['user_name'] = $user['nama_lengkap'];
        $_SESSION['user_email'] = $user['email_institusi'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        session_regenerate_id(true); // Keamanan Session
    }
}
