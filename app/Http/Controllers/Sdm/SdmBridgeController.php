<?php

namespace App\Http\Controllers\Sdm;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Jembatan modul SDM legacy (PHP native) ke dalam Laravel.
 * - /sdm                → shell lengkap (DashboardController::index)
 * - /sdm/index.php?url= → endpoint AJAX legacy (dipakai global-sdm.js)
 * - /sdm/{any}          → rute legacy lainnya
 *
 * Tampilan & logika bisnis 100% dari kode asli (disalin utuh di
 * app/Modules/Sdm/Legacy/app/) — hanya auth & URL yang dijembatani.
 */
class SdmBridgeController extends Controller
{
    private static bool $autoloaderRegistered = false;

    public function __invoke(Request $request, ?string $any = null)
    {
        // Hanya pengguna internal berhak modul SDM (middleware module:sdm sudah
        // memvalidasi; di sini tinggal user aktif).
        $user = $request->user();
        if (!$user || !$user->isActive()) {
            abort(403, 'Akun tidak aktif atau belum login.');
        }

        // Layani file upload legacy (foto presensi, lampiran izin, dll.) secara terautentikasi
        // URL yang diminta JS/View legacy: /sdm/public/uploads/... atau /sdm/uploads/...
        $requestSubPath = trim(preg_replace('#^sdm/?#', '', trim($request->path(), '/')), '/');
        if (preg_match('#^(?:public/)?uploads/(.+)$#i', $requestSubPath, $m)) {
            $baseUploads = realpath(dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/public/uploads');
            $candidate   = $baseUploads ? realpath($baseUploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $m[1])) : false;
            if ($baseUploads && $candidate && strpos($candidate, $baseUploads . DIRECTORY_SEPARATOR) === 0 && is_file($candidate)) {
                $relPath = 'uploads/' . ltrim(str_replace('\\', '/', $m[1]), '/');
                $isPrivileged = $user->isSuperadmin()
                    || $user->hasRole('sdm.admin', 'sdm.pimpinan')
                    || in_array(session('module_role_sdm'), ['admin', 'viewer'], true);

                if (! $isPrivileged) {
                    $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
                    $idPeg = (int) ($user->id_pegawai ?? 0);
                    $owns = false;
                    if ($idPeg > 0) {
                        $q1 = $pdo->prepare('SELECT COUNT(*) FROM sdm_izin WHERE id_pegawai = ? AND file_lampiran LIKE ?');
                        $q1->execute([$idPeg, '%' . $relPath]);
                        $q2 = $pdo->prepare('SELECT COUNT(*) FROM sdm_presensi_log WHERE id_pegawai = ? AND (foto_masuk LIKE ? OR foto_pulang LIKE ?)');
                        $q2->execute([$idPeg, '%' . $relPath, '%' . $relPath]);
                        $q3 = $pdo->prepare('SELECT COUNT(*) FROM sdm_pegawai WHERE id_pegawai = ? AND foto_profil LIKE ?');
                        $q3->execute([$idPeg, '%' . $relPath]);
                        $owns = ((int) $q1->fetchColumn() > 0) || ((int) $q2->fetchColumn() > 0) || ((int) $q3->fetchColumn() > 0);
                    }
                    abort_unless($owns, 403, 'Anda tidak memiliki akses ke berkas ini.');
                }

                return response()->file($candidate);
            }
            abort(404, 'File tidak ditemukan.');
        }

        // Shim harus lebih dulu: menyediakan url(), sesi, dan sinkron user legacy
        require_once dirname(__DIR__, 3) . '/Modules/Sdm/Compat/legacy_shim.php';

        legacy_sdm_boot_session();
        legacy_sdm_sync_user($user);

        // Bridge autoloader kelas legacy (didaftarkan sekali per proses)
        if (!self::$autoloaderRegistered) {
            spl_autoload_register(function ($class) {
                $file = dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/app/' . str_replace('\\', '/', $class) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }, true, true);
            self::$autoloaderRegistered = true;
        }

        // Nyalakan Config legacy (kredensial DB dari .env aplikasi)
        if (!class_exists(\Config\Database::class, false)) {
            \Core\Env::load(dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/.env');
            require_once dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/app/Config/Database.php';
        }

        // Tentukan url legacy:
        // - /sdm/index.php?url=dashboard/x  → query
        // - /sdm/auth, /sdm/dashboard       → path
        $legacyUrl = $request->query('url');
        if ($legacyUrl === null) {
            $path = trim($request->path(), '/');
            $path = preg_replace('#^(sdm/?)#', '', $path);
            $path = preg_replace('#^index\.php/?#', '', $path);
            $legacyUrl = trim((string) $path, '/');
        }
        $_GET['url'] = $legacyUrl;

        // Router legacy bekerja relatif terhadap CWD: chdir ke public virtual & pulihkan di finally
        $previousCwd = getcwd();
        $failed = false;
        $output = '';
        $obLevel = ob_get_level();

        try {
            chdir(dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/public');
            // Helper keamanan legacy (verify_csrf, csrf_token, dll.)
            require_once dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/app/Helpers/Security.php';

            // Router legacy: class dimuat sekali per-proses, eksekusi tiap request
            require_once dirname(__DIR__, 3) . '/Modules/Sdm/Legacy/app/Core/App.php';

            // Tangkap output legacy (echo) sebagai response Laravel
            ob_start();
            new \Core\App();
            $output = (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }
            report($e);
            $failed = true;
        } finally {
            if ($previousCwd !== false) {
                chdir($previousCwd);
            }
        }

        if ($failed) {
            return response('Terjadi kesalahan pada modul SDM. Silakan coba lagi atau hubungi administrator.', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $status = http_response_code() ?: 200;

        // Catat semua aksi mutasi di modul SDM legacy (tambah/ubah/hapus/approve/sync)
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            $this->recordLegacyMutationAudit($request, (string) $legacyUrl, $status, $output);
        }

        // Teruskan header legacy (Location untuk redirect antar halaman, JSON, dll.)
        $response = response($output !== '' ? $output : ' ', $status)
            ->header('Content-Type', 'text/html; charset=UTF-8');
        foreach (headers_list() as $header) {
            [$name, $value] = array_pad(explode(':', $header, 2), 2, '');
            $response->headers->set(trim($name), trim($value));
        }

        // redirect() legacy tidak set status kode → paksa 302 bila ada Location
        if ($response->headers->has('Location') && $status === 200) {
            return $response->setStatusCode(302);
        }

        return $response;
    }

    /**
     * Rekam aktivitas mutasi (POST/PUT/PATCH/DELETE) modul SDM legacy ke audit_logs.
     * Data rahasia (password, token, NIK, NPWP, rekening, BPJS) otomatis disaring.
     */
    private function recordLegacyMutationAudit(Request $request, string $legacyUrl, int $status, string $output): void
    {
        try {
            $segments = array_values(array_filter(explode('/', trim($legacyUrl, '/'))));
            $actionParts = array_slice($segments, 0, 2);
            $action = 'sdm.' . ($actionParts ? implode('.', $actionParts) : 'action');
            $action = substr(preg_replace('/[^a-zA-Z0-9._-]/', '_', $action), 0, 96);

            // Abaikan endpoint baca-saja yang kebetulan memakai POST (mis. get_*, list_*, load_*)
            $lastSeg = strtolower((string) ($actionParts[1] ?? $actionParts[0] ?? ''));
            if (preg_match('/^(get_|list_|load_|check_|fetch_)/', $lastSeg)) {
                return;
            }

            $excluded = [
                '_token', 'csrf_token', 'password', 'password_confirmation', 'current_password',
                'new_password', 'old_password', 'nik', 'npwp', 'no_rekening', 'bpjs_tk', 'bpjs_kes',
            ];
            $payload = Arr::except($request->post(), $excluded);

            // Ringkas nilai panjang agar audit_logs tetap ringan
            foreach ($payload as $k => $v) {
                if (is_string($v) && mb_strlen($v) > 120) {
                    $payload[$k] = mb_substr($v, 0, 120) . '…';
                }
            }

            $decoded = json_decode($output, true);
            $props = [
                'method' => $request->method(),
                'endpoint' => $legacyUrl,
                'status' => $status,
            ];
            if (is_array($decoded) && array_key_exists('success', $decoded)) {
                $props['success'] = (bool) $decoded['success'];
                if (! empty($decoded['message']) && is_string($decoded['message'])) {
                    $props['message'] = mb_substr($decoded['message'], 0, 160);
                }
            }
            if (! empty($segments[2])) {
                $props['target'] = $segments[2];
            }
            if (! empty($payload)) {
                $props['payload'] = $payload;
            }

            Audit::log($action, subject: null, properties: $props, moduleSlug: 'sdm');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
