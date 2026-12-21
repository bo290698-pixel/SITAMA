<?php

namespace Controllers;

use Core\Controller;
use Models\SDMModel;
use Core\Env;

/**
 * API Controller (Aplikasi SDM)
 * Menyediakan endpoint publik untuk integrasi eksternal seperti Webhook Fingerspot Cloud
 */
class ApiController extends Controller
{
    private $sdmModel;

    public function __construct()
    {
        $this->sdmModel = new SDMModel();
    }

    /**
     * Webhook Receiver: Memproses data kiriman real-time dari Fingerspot Cloud
     * Endpoint: /sistem_sdm/public/index.php?url=api/webhook_fingerspot
     */
    public function webhook_fingerspot()
    {
        // 1. Ambil data payload dari request body
        $rawInput = file_get_contents('php://input');
        
        // Log payload masuk untuk membantu melacak proses debug
        $logDir = dirname(__DIR__, 2) . '/storage/logs/';
        if (is_dir($logDir)) {
            file_put_contents($logDir . 'webhook.log', "[" . date('Y-m-d H:i:s') . "] IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN') . " | Raw: " . $rawInput . PHP_EOL, FILE_APPEND);
        }

        $payload = json_decode($rawInput, true);

        if (!$payload) {
            $this->jsonResponse(['success' => false, 'message' => 'Format payload JSON tidak valid.'], 400);
        }

        // 2. Keamanan: Validasi Token atau Verifikasi Mesin Fingerspot Terdaftar
        $headers = [];
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            // Fallback jika getallheaders tidak tersedia
            foreach ($_SERVER as $name => $value) {
                if (substr($name, 0, 5) == 'HTTP_') {
                    $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
                }
            }
        }

        // Cari Authorization Header, Query Parameter, atau Body Parameter
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token = $_GET['token'] ?? $_POST['token'] ?? $payload['token'] ?? '';
        
        if (empty($token) && preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $token = $matches[1];
        }

        $expectedToken = trim(Env::get('FINGERSPOT_WEBHOOK_TOKEN') ?? '');
        $cloudId = $payload['cloud_id'] ?? ($payload['data']['cloud_id'] ?? null);

        // Verifikasi mesin terdaftar jika request datang tanpa token
        $registeredMachine = null;
        if (!empty($cloudId)) {
            $registeredMachine = $this->sdmModel->getMesinByCloudId($cloudId);
        }

        $isAuthorized = false;
        if (!empty($expectedToken)) {
            if (!empty($token) && hash_equals($expectedToken, $token)) {
                $isAuthorized = true;
            }
        } elseif ($registeredMachine) {
            // Fallback hanya jika token belum dikonfigurasi dan cloud_id mesin terdaftar
            $isAuthorized = true;
        }

        if (!$isAuthorized) {
            if (is_dir($logDir)) {
                file_put_contents($logDir . 'webhook.log', "[" . date('Y-m-d H:i:s') . "] UNAUTHORIZED IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN') . " | Cloud ID: '$cloudId' | Token provided: " . (!empty($token) ? 'YES' : 'NO') . PHP_EOL, FILE_APPEND);
            }
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Token tidak valid atau mesin tidak terdaftar.'], 401);
        }

        // 3. Ekstrak data berdasarkan tipe payload (get_userinfo vs real-time scan/attlog)
        $payloadType = $payload['type'] ?? '';

        if ($payloadType === 'get_userinfo' || (isset($payload['data']) && !is_numeric(key($payload['data'])) && (isset($payload['data']['privilege']) || isset($payload['data']['template']) || isset($payload['data']['finger']) || isset($payload['data']['name'])))) {
            // Ini adalah webhook callback untuk Get UserInfo
            $cloudId = $payload['cloud_id'] ?? null;
            $transId = $payload['trans_id'] ?? null;
            $userData = $payload['data'] ?? null;

            if (!$userData || !isset($userData['pin'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Data user tidak valid dalam payload.'], 400);
            }

            // Gabungkan metadata ke data user
            $userData['cloud_id'] = $cloudId;
            $userData['trans_id'] = $transId;

            // Simpan atau update data user fingerspot ke DB
            $saved = $this->sdmModel->saveFingerspotUser($userData);

            if ($saved) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Data userinfo Fingerspot berhasil disimpan/diperbarui.'
                ]);
            } else {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Gagal menyimpan data userinfo Fingerspot ke database.'
                ], 500);
            }
        }

        // 4. Ekstrak data scan dari payload (Untuk Real-time Log Kehadiran)
        $logs = [];
        if (isset($payload['data'])) {
            if (is_array($payload['data'])) {
                if (isset($payload['data']['pin'])) {
                    // Single log object
                    $logs = [$payload['data']];
                } else {
                    // Array of log objects
                    $logs = $payload['data'];
                }
            }
        } elseif (is_array($payload)) {
            if (isset($payload[0]['pin'])) {
                $logs = $payload;
            } else {
                $logs = [$payload];
            }
        }

        if (empty($logs)) {
            $this->jsonResponse(['success' => false, 'message' => 'Tidak ada data presensi yang ditemukan dalam payload.'], 400);
        }

        $savedCount = 0;
        foreach ($logs as $log) {
            $pin = $log['pin'] ?? null;
            $scanDate = $log['scan_date'] ?? $log['scan'] ?? null;
            $statusScan = $log['status_scan'] ?? 0;
            $cloudId = $log['cloud_id'] ?? $payload['cloud_id'] ?? null; // Serial Number mesin asal

            if (!$pin || !$scanDate) {
                continue;
            }

            $date = date('Y-m-d', strtotime($scanDate));
            $time = date('H:i:s', strtotime($scanDate));

            // Cari pegawai berdasarkan PIN
            $pegawai = $this->sdmModel->getPegawaiByPin($pin);
            if (!$pegawai) {
                continue; // Skip jika PIN tidak terdaftar di sistem SDM
            }

            // Cari ID mesin berdasarkan Cloud ID (Serial Number)
            $idMesin = null;
            if ($cloudId) {
                $mesin = $this->sdmModel->getMesinByCloudId($cloudId);
                if ($mesin) {
                    $idMesin = $mesin['id'];
                }
            }

            // Simpan/Update data kehadiran menggunakan logika internal berbasis waktu (Idempotent)
            $this->sdmModel->savePresenceFromFinger($pegawai['id_pegawai'], $date, $time, $idMesin, $statusScan);
            $savedCount++;
        }

        $this->jsonResponse([
            'success' => true,
            'message' => "Proses webhook berhasil. Memproses $savedCount log presensi."
        ]);
    }
}
