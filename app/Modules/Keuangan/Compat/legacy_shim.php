<?php

/**
 * Shim kompatibilitas legacy SIMAKU (Keuangan) ke dalam Laravel SITAMA.
 */

if (!function_exists('legacy_keu_url')) {
    function legacy_keu_url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (preg_match('#^(css|js|img)/#', $path)) {
            return '/assets/keuangan/' . $path;
        }

        if ($path === '' || $path === '/') {
            return '/keuangan/';
        }

        return '/keuangan/' . ltrim($path, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return legacy_keu_url($path);
    }
}

if (!function_exists('legacy_keu_redirect')) {
    function legacy_keu_redirect(string $path): void
    {
        header('Location: ' . legacy_keu_url($path));
        exit;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): void
    {
        legacy_keu_redirect($path);
    }
}

if (!function_exists('legacy_keu_boot_session')) {
    function legacy_keu_boot_session(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('KEU_SESSION_ID');

            if (isset($_COOKIE['KEU_SESSION_ID'])
                && !preg_match('/^[A-Za-z0-9,-]{1,128}$/', $_COOKIE['KEU_SESSION_ID'])) {
                unset($_COOKIE['KEU_SESSION_ID']);
            }

            ini_set('session.gc_maxlifetime', '1800');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }
}

if (!function_exists('legacy_keu_sync_user')) {
    function legacy_keu_sync_user(\App\Models\User $user): void
    {
        $role = 'pengaju';
        if ($user->isSuperadmin() || $user->hasRole('keuangan.admin', 'keu.admin')) {
            $role = 'admin';
        } elseif ($user->hasRole('keuangan.pimpinan', 'keu.pimpinan')) {
            $role = 'approver';
        } elseif ($user->hasRole('keuangan.staff', 'keu.staff')) {
            $role = 'pengaju';
        }

        $effectiveRole = session('module_role_keuangan');
        if ($effectiveRole === 'admin' && ($user->isSuperadmin() || $user->hasRole('keuangan.admin', 'keu.admin'))) {
            $role = 'admin';
        } elseif ($effectiveRole === 'viewer' && ($user->isSuperadmin() || $user->hasRole('keuangan.pimpinan', 'keu.pimpinan', 'keuangan.admin', 'keu.admin'))) {
            $role = 'approver';
        } elseif ($effectiveRole === 'user') {
            $role = 'pengaju';
        }

        $_SESSION['user_id'] = (int) $user->id;
        $_SESSION['user_role'] = $role;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_name'] = $user->name ?: 'Pengguna';
    }
}
