<?php

namespace App\Http\Controllers\Sdm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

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
}
