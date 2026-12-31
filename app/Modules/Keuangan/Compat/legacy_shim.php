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
        $pdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();

        $stmt = $pdo->prepare('SELECT id, nama_lengkap, email, role, unit_kerja_id, jabatan, foto, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$user->email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row && $user->isSuperadmin()) {
            $stmt = $pdo->prepare("SELECT id, nama_lengkap, email, role, unit_kerja_id, jabatan, foto, is_active FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row) {
            $defaultRole = $user->hasRole('keu.admin') ? 'admin' : 'pengaju';
            $ins = $pdo->prepare('INSERT INTO users (nama_lengkap, email, password, role, jabatan, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            $ins->execute([
                $user->name,
                $user->email,
                password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                $defaultRole,
                'Pegawai STITMA',
            ]);
            $newId = (int) $pdo->lastInsertId();
            $row = [
                'id' => $newId,
                'nama_lengkap' => $user->name,
                'email' => $user->email,
                'role' => $defaultRole,
                'unit_kerja_id' => null,
                'jabatan' => 'Pegawai STITMA',
                'foto' => null,
                'is_active' => 1,
            ];
        }

        $effectiveRole = session('module_role_keuangan');
        $role = $row['role'];
        if ($effectiveRole === 'admin') {
            $role = 'admin';
        } elseif ($effectiveRole === 'viewer') {
            $role = 'approver';
        } elseif ($effectiveRole === 'user') {
            $role = 'pengaju';
        }

        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['user_role'] = $role;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_name'] = $user->name ?: ($row['nama_lengkap'] ?? 'Pengguna');
    }
}
