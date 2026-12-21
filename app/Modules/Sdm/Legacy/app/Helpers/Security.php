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

            // Terima juga token Laravel (meta csrf-token di-render oleh helper Laravel)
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
        // Delegasikan ke shim modul (jembatan Laravel) bila tersedia
        if (function_exists('legacy_sdm_url')) {
            return legacy_sdm_url((string) $path);
        }
        if (preg_match('#^https?://#i', (string) $path)) {
            return $path;
        }
        // Jika diakses lewat browser (web server context), buat base URL secara dinamis mengikuti host aktif
        if (isset($_SERVER['HTTP_HOST'])) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443 || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? "https://" : "http://";
            $host = $_SERVER['HTTP_HOST'];
            
            // Cari subfolder jika ada (misal /sdm.stitmadani.online)
            $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
            $baseFolder = '';
            if (preg_match('#^/([^/]+)/#', $scriptName, $matches)) {
                // Jangan masukkan 'public' sebagai subfolder URL jika diakses via rewrite root
                if ($matches[1] !== 'public') {
                    $baseFolder = '/' . $matches[1];
                }
            }
            $base = $protocol . $host . $baseFolder;
        } else {
            // Fallback ke .env jika dijalankan via CLI
            $base = \Core\Env::get('BASE_URL', 'https://sdm.stitmadani.ac.id');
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

if (!function_exists('format_lokasi_mesin')) {
    /**
     * Helper untuk menampilkan Nama Lokasi atau Nama Mesin Presensi
     * - Jika presensi via lokasi: Nama lokasi yang dibuat oleh admin
     * - Jika presensi via mesin fingerspot: Nama mesin fingerspot
     * - Default: '-'
     */
    function format_lokasi_mesin($row, $type = 'masuk') {
        if (empty($row) || !is_array($row)) return '-';
        
        $lokasi = ($type === 'masuk') ? ($row['lokasi_masuk'] ?? null) : ($row['lokasi_pulang'] ?? null);
        $mesin = ($type === 'masuk') ? ($row['mesin_masuk'] ?? null) : ($row['mesin_pulang'] ?? null);
        $coords = ($type === 'masuk') ? ($row['lat_long_masuk'] ?? null) : ($row['lat_long_pulang'] ?? null);
        $jam = ($type === 'masuk') ? ($row['jam_masuk'] ?? null) : ($row['jam_pulang'] ?? null);
        $isKoreksi = ($row['is_koreksi'] ?? 0) == 1;

        // 1. Jika tercatat via lokasi presensi (nama lokasi dari admin)
        if (!empty($lokasi)) {
            return trim($lokasi);
        }

        // 2. Fallback jika ada koordinat GPS atau catatan lokasi GPS
        if (!empty($coords)) {
            if ((!empty($row['status_kehadiran']) && strpos(strtolower($row['status_kehadiran']), 'dinas') !== false) ||
                (!empty($row['catatan_admin']) && strpos(strtolower($row['catatan_admin']), 'dinas luar') !== false)) {
                return 'Dinas Luar (GPS)';
            }
            if (!empty($row['catatan_admin']) && preg_match('/(?:di|Lokasi \()([\w\s\(\)\-]+?)(?:\.|\)|$)/i', $row['catatan_admin'], $m)) {
                return trim($m[1]);
            }
            return 'Kampus Utama STIT Madani';
        }

        // 3. Jika tercatat via mesin fingerspot
        if (!empty($mesin)) {
            return trim($mesin);
        }

        // 4. Jika manual koreksi admin (hanya jika jam presensi terkait memang terisi)
        if ($isKoreksi && !empty($jam) && $jam !== '-' && $jam !== '-- : --' && $jam !== '-- : -- : --') {
            return 'Manual (Koreksi)';
        }

        // 5. Default jika tidak ada / belum absen
        return '-';
    }
}
