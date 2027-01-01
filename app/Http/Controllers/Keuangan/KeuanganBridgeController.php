<?php

namespace App\Http\Controllers\Keuangan;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Jembatan modul Keuangan (SIMAKU) ke dalam Laravel SITAMA.
 */
class KeuanganBridgeController extends Controller
{
    private static bool $autoloaderRegistered = false;

    public function __invoke(Request $request, ?string $any = null)
    {
        $user = $request->user();
        if (!$user || !$user->isActive()) {
            abort(403, 'Akun tidak aktif atau belum login.');
        }

        // Layani file upload legacy (/keuangan/uploads/... atau /keuangan/public/uploads/...)
        $requestSubPath = trim(preg_replace('#^keuangan/?#', '', trim($request->path(), '/')), '/');
        if (preg_match('#^(?:public/)?uploads/(.+)$#i', $requestSubPath, $m)) {
            $baseUploads = realpath(dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/public/uploads');
            $candidate   = $baseUploads ? realpath($baseUploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $m[1])) : false;
            if ($baseUploads && $candidate && strpos($candidate, $baseUploads . DIRECTORY_SEPARATOR) === 0 && is_file($candidate)) {
                $relPath = 'uploads/' . ltrim(str_replace('\\', '/', $m[1]), '/');
                $isPrivileged = $user->isSuperadmin()
                    || $user->hasRole('keuangan.admin', 'keu.admin', 'keuangan.pimpinan', 'keu.pimpinan')
                    || in_array(session('module_role_keuangan'), ['admin', 'viewer'], true);

                if (! $isPrivileged) {
                    $pdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
                    $q1 = $pdo->prepare('SELECT COUNT(*) FROM keu_pengajuan WHERE user_id = ? AND file_pendukung LIKE ?');
                    $q1->execute([$user->id, '%' . $relPath]);
                    $q2 = $pdo->prepare('SELECT COUNT(*) FROM keu_laporan WHERE user_id = ? AND file_bukti LIKE ?');
                    $q2->execute([$user->id, '%' . $relPath]);
                    $owns = ((int) $q1->fetchColumn() > 0) || ((int) $q2->fetchColumn() > 0);
                    abort_unless($owns, 403, 'Anda tidak memiliki akses ke berkas ini.');
                }

                return response()->file($candidate);
            }
            abort(404, 'File tidak ditemukan.');
        }

        require_once dirname(__DIR__, 3) . '/Modules/Keuangan/Compat/legacy_shim.php';

        legacy_keu_boot_session();
        legacy_keu_sync_user($user);

        if (!self::$autoloaderRegistered) {
            spl_autoload_register(function ($class) {
                $file = dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/app/' . str_replace('\\', '/', $class) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }, true, true);
            self::$autoloaderRegistered = true;
        }

        if (!class_exists(\Config\Database::class, false)) {
            \Core\Env::load(dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/.env');
            require_once dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/app/Config/Database.php';
        }

        $legacyUrl = $request->query('url');
        if ($legacyUrl === null) {
            $path = trim($request->path(), '/');
            $path = preg_replace('#^(keuangan/?)#', '', $path);
            $path = preg_replace('#^index\.php/?#', '', $path);
            $legacyUrl = trim((string) $path, '/');
        }
        $_GET['url'] = $legacyUrl;

        $previousCwd = getcwd();
        $failed = false;
        $output = '';
        $obLevel = ob_get_level();

        try {
            chdir(dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/public');
            require_once dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/app/Helpers/Security.php';
            require_once dirname(__DIR__, 3) . '/Modules/Keuangan/Legacy/app/Core/App.php';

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
            return response('Terjadi kesalahan pada modul Keuangan. Silakan coba lagi atau hubungi administrator.', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $status = http_response_code() ?: 200;

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            $this->recordLegacyMutationAudit($request, (string) $legacyUrl, $status, $output);
        }

        $response = response($output !== '' ? $output : ' ', $status)
            ->header('Content-Type', 'text/html; charset=UTF-8');
        foreach (headers_list() as $header) {
            [$name, $value] = array_pad(explode(':', $header, 2), 2, '');
            $response->headers->set(trim($name), trim($value));
        }

        if ($response->headers->has('Location') && $status === 200) {
            return $response->setStatusCode(302);
        }

        return $response;
    }

    private function recordLegacyMutationAudit(Request $request, string $legacyUrl, int $status, string $output): void
    {
        try {
            $segments = array_values(array_filter(explode('/', trim($legacyUrl, '/'))));
            $actionParts = array_slice($segments, 0, 2);
            $action = 'keuangan.' . ($actionParts ? implode('.', $actionParts) : 'action');
            $action = substr(preg_replace('/[^a-zA-Z0-9._-]/', '_', $action), 0, 96);

            $excluded = ['_token', 'csrf_token', 'password', 'password_confirmation', 'konfirmasi'];
            $payload = Arr::except($request->post(), $excluded);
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
            if (! empty($payload)) {
                $props['payload'] = $payload;
            }

            Audit::log($action, subject: null, properties: $props, moduleSlug: 'keuangan');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
