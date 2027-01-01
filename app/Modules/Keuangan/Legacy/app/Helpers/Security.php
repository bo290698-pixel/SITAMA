<?php

if (!function_exists('e')) {
    function e($string) { return htmlspecialchars($string, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sessionToken = $_SESSION['csrf_token'] ?? '';
            $requestToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

            $valid = false;
            if (is_string($requestToken) && $requestToken !== '') {
                if ($sessionToken !== '' && hash_equals($sessionToken, $requestToken)) {
                    $valid = true;
                } elseif (function_exists('csrf_token') && csrf_token() && hash_equals(csrf_token(), $requestToken)) {
                    $valid = true;
                }
            }

            if (!$valid) {
                $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')
                    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
                    || isset($_SERVER['HTTP_X_CSRF_TOKEN']);
                if ($isAjax) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Sesi keamanan (CSRF) tidak valid. Silakan muat ulang halaman.']);
                    exit;
                }
                http_response_code(403);
                die('CSRF Validation Failed.');
            }
        }
    }
}

if (!function_exists('url')) {
    function url($path = '') {
        $envBase = \Core\Env::get('BASE_URL');
        if (!empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'];
            if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
                $base = $scheme . $host . '/simaku.stitmadani.ac.id';
            } else {
                $base = !empty($envBase) ? $envBase : ($scheme . $host . '/simaku.stitmadani.ac.id');
            }
        } else {
            $base = !empty($envBase) ? $envBase : 'http://localhost/simaku.stitmadani.ac.id';
        }
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect($path) {
        header('Location: ' . url($path));
        exit;
    }
}
