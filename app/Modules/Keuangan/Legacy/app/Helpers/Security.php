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
            $postToken    = $_POST['csrf_token'] ?? '';
            if (empty($sessionToken) || empty($postToken) || !hash_equals($sessionToken, $postToken)) {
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
