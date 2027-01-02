<?php

/**
 * Shim kompatibilitas legacy SDM (jembatan ke Laravel).
 * Dimuat SEBELUM helper lama sehingga url() versi Laravel-asset yang menang
 * (helper lama terlindungi function_exists, jadi tidak menimpa definisi ini).
 *
 * - url('css/...') / url('js/...') / url('img/...') → /assets/sdm/...
 * - url('') → base untuk window.BASE_URL (AJAX menempel 'index.php?url=')
 * - redirect() → header Location (sama perilaku dengan versi lama)
 */

if (!function_exists('legacy_sdm_url')) {
    function legacy_sdm_url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        // Aset dipindah ke /assets/sdm/ milik Laravel
        if (preg_match('#^(css|js|img)/#', $path)) {
            return '/assets/sdm/' . $path;
        }

        // Base URL untuk shell (JS menempel 'index.php?url=')
        if ($path === '' || $path === '/') {
            return '/sdm/';
        }

        return '/sdm/' . ltrim($path, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return legacy_sdm_url($path);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): void
    {
        header('Location: ' . legacy_sdm_url($path));
        exit;
    }
}

if (!function_exists('legacy_redirect')) {
    /**
     * Redirect legacy: header + exit (tidak bisa memakai redirect() bawaan
     * Laravel karena nama helper sudah terpakai).
     */
    function legacy_redirect(string $path): void
    {
        header('Location: ' . legacy_sdm_url($path));
        exit;
    }
}

if (!function_exists('legacy_sdm_boot_session')) {
    /**
     * Mulai sesi PHP native legacy (nama cookie sendiri, tidak bentrok Laravel).
     */
    function legacy_sdm_boot_session(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('SDM_SESSION_ID');

            // Buang session ID yang rusak/ilegal (mis. cookie sisa Laravel)
            if (isset($_COOKIE['SDM_SESSION_ID'])
                && !preg_match('/^[A-Za-z0-9,-]{1,128}$/', $_COOKIE['SDM_SESSION_ID'])) {
                unset($_COOKIE['SDM_SESSION_ID']);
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

if (!function_exists('legacy_sdm_sync_user')) {
    /**
     * Sinkronkan sesi legacy dari user Laravel yang login.
     * Mapping: email core = email sdm_users. Superadmin core dipetakan ke
     * akun superadmin legacy untuk akses penuh di modul SDM (dev).
     */
    function legacy_sdm_sync_user(\App\Models\User $user): void
    {
        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();

        $stmt = $pdo->prepare('SELECT id, id_pegawai, role, is_superadmin FROM sdm_users WHERE email = ? LIMIT 1');
        $stmt->execute([$user->email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            // Fallback cocokkan via nama pegawai di sdm_pegawai (mis. Romy login dengan email keuangan@)
            $stmtName = $pdo->prepare(
                'SELECT u.id, u.id_pegawai, u.role, u.is_superadmin
                 FROM sdm_users u
                 JOIN sdm_pegawai p ON p.id_pegawai = u.id_pegawai
                 WHERE LOWER(TRIM(p.nama_lengkap)) = LOWER(TRIM(?))
                 LIMIT 1'
            );
            $stmtName->execute([$user->name]);
            $row = $stmtName->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row && $user->isSuperadmin()) {
            $stmt = $pdo->prepare("SELECT id, id_pegawai, role, is_superadmin FROM sdm_users WHERE is_superadmin = 1 ORDER BY id LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row && $user->hasModuleRole('sdm')) {
            $defaultRole = $user->hasRole('sdm.admin') ? 'admin' : ($user->hasRole('sdm.pimpinan') ? 'viewer' : 'user');
            $row = [
                'id' => (int) $user->id,
                'id_pegawai' => null,
                'role' => $defaultRole,
                'is_superadmin' => 0,
            ];
        }

        if (!$row) {
            http_response_code(403);
            exit('Akun Anda belum terhubung dengan data SDM. Hubungi administrator.');
        }

        // Peran efektif: pilihan user di portal (masuk sebagai Admin/Pegawai/Pimpinan)
        // menimpa role asli akun. Non-superadmin tidak bisa memilih peran di atasnya
        // (dibatasi di ModuleEnterController).
        $effectiveRole = session('module_role_sdm');
        $role = in_array($effectiveRole, ['admin', 'user', 'viewer'], true)
            ? $effectiveRole
            : $row['role'];

        // Aplikasi SDM legacy mengharapkan $_SESSION['user_id'] berisi id_pegawai
        // (lihat AuthController::setSession dan seluruh method DashboardController).
        $_SESSION['user_id'] = $row['id_pegawai'] !== null ? (int) $row['id_pegawai'] : (int) $row['id'];
        $_SESSION['sdm_user_id'] = (int) $row['id'];
        $_SESSION['id_pegawai'] = $row['id_pegawai'] !== null ? (int) $row['id_pegawai'] : null;
        $_SESSION['user_role'] = $role;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_name'] = $user->name;
        $_SESSION['is_superadmin'] = (int) $row['is_superadmin'];
    }
}
