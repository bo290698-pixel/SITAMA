<?php

namespace Services;

use Core\Env;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;

/**
 * GoogleDriveService
 *
 * Layanan penyimpanan file jangka panjang ke Google Drive API untuk
 * meminimalkan pemakaian inodes/storage di server hosting web.
 *
 * Mendukung 2 metode autentikasi via .env:
 * 1. Service Account JSON (GOOGLE_DRIVE_CREDENTIALS_PATH) - Direkomendasikan
 * 2. OAuth2 Refresh Token (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_DRIVE_REFRESH_TOKEN)
 */
class GoogleDriveService
{
    private $driveService = null;
    private $rootFolderId = null;

    public function __construct()
    {
        $this->rootFolderId = trim((string) Env::get('GOOGLE_DRIVE_FOLDER_ID', ''));
    }

    /**
     * Cek apakah fitur Google Drive diaktifkan dan kredensial tersedia.
     */
    public static function isEnabled(): bool
    {
        $enabled = strtolower(trim((string) Env::get('GOOGLE_DRIVE_ENABLED', 'false')));
        if ($enabled !== 'true' && $enabled !== '1') {
            return false;
        }

        $credPath = self::resolveCredentialsPath();
        $refreshToken = trim((string) Env::get('GOOGLE_DRIVE_REFRESH_TOKEN', ''));

        return ($credPath !== null && file_exists($credPath)) || !empty($refreshToken);
    }

    private static function resolveCredentialsPath(): ?string
    {
        $rawPath = trim((string) Env::get('GOOGLE_DRIVE_CREDENTIALS_PATH', ''));
        if (empty($rawPath)) {
            return null;
        }
        if (preg_match('/^[a-zA-Z]:\\\\|^\//', $rawPath)) {
            return $rawPath;
        }
        return dirname(__DIR__, 2) . '/' . ltrim($rawPath, '/');
    }

    /**
     * Inisialisasi Google Drive Client (lazy loading).
     */
    private function getDrive(): Drive
    {
        if ($this->driveService !== null) {
            return $this->driveService;
        }

        $client = new Client();
        $client->setApplicationName('Sistem SDM STIT Madani');
        $client->setScopes([Drive::DRIVE, Drive::DRIVE_FILE]);

        $refreshToken = trim((string) Env::get('GOOGLE_DRIVE_REFRESH_TOKEN', ''));
        $credPath = self::resolveCredentialsPath();

        // Jika Refresh Token diisi di .env, utamakan OAuth2 (karena mendukung Google Drive pribadi)
        if (!empty($refreshToken)) {
            // Mode: OAuth2 Refresh Token (Personal Google Drive / Workspace)
            $client->setClientId(Env::get('GOOGLE_CLIENT_ID'));
            $client->setClientSecret(Env::get('GOOGLE_CLIENT_SECRET'));
            $accessToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
            if (isset($accessToken['error'])) {
                throw new \Exception('Gagal memperbarui token Google Drive: ' . ($accessToken['error_description'] ?? $accessToken['error']));
            }
        } elseif ($credPath !== null && file_exists($credPath)) {
            // Mode: Service Account JSON (Hanya untuk Shared Drive / Google Workspace)
            $client->setAuthConfig($credPath);
        } else {
            throw new \Exception('Kredensial Google Drive (Refresh Token atau Service Account JSON) belum dikonfigurasi.');
        }

        $this->driveService = new Drive($client);
        return $this->driveService;
    }

    /**
     * Cari atau buat subfolder di dalam folder induk Google Drive.
     */
    private function getOrCreateSubFolder(string $folderName): ?string
    {
        $drive = $this->getDrive();
        $parentId = !empty($this->rootFolderId) ? $this->rootFolderId : 'root';

        $safeName = str_replace("'", "\\'", $folderName);
        $q = "name = '{$safeName}' and mimeType = 'application/vnd.google-apps.folder' and '{$parentId}' in parents and trashed = false";
        $results = $drive->files->listFiles([
            'q'                         => $q,
            'spaces'                    => 'drive',
            'fields'                    => 'files(id, name)',
            'supportsAllDrives'         => true,
            'includeItemsFromAllDrives' => true,
        ]);

        if (count($results->getFiles()) > 0) {
            return $results->getFiles()[0]->getId();
        }

        $folderMeta = new DriveFile([
            'name'     => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$parentId],
        ]);
        $created = $drive->files->create($folderMeta, [
            'fields'            => 'id',
            'supportsAllDrives' => true,
        ]);
        return $created->getId();
    }

    /**
     * Unggah file lokal ke Google Drive dan kembalikan URL publik untuk disimpan di database.
     *
     * @param string      $localPath      Path absolut file di server lokal
     * @param string      $remoteFileName Nama file tujuan di Google Drive
     * @param string      $subFolder      Subfolder kategori: 'Presensi', 'Izin_Cuti', 'Profil'
     * @param string|null $mimeType       MIME type opsional (otomatis dideteksi jika null)
     * @return array{success: bool, file_id: string, url: string, web_view_link: string}
     */
    public function uploadFile(string $localPath, string $remoteFileName, string $subFolder = 'Umum', ?string $mimeType = null): array
    {
        if (!file_exists($localPath)) {
            throw new \Exception("File lokal tidak ditemukan untuk diunggah: {$localPath}");
        }

        $drive = $this->getDrive();
        $targetFolderId = $this->getOrCreateSubFolder($subFolder);

        if ($mimeType === null && function_exists('mime_content_type')) {
            $mimeType = mime_content_type($localPath) ?: 'application/octet-stream';
        }

        $fileMetadata = new DriveFile([
            'name'    => $remoteFileName,
            'parents' => $targetFolderId ? [$targetFolderId] : [],
        ]);

        $content = file_get_contents($localPath);
        $uploadedFile = $drive->files->create($fileMetadata, [
            'data'              => $content,
            'mimeType'          => $mimeType ?: 'application/octet-stream',
            'uploadType'        => 'multipart',
            'fields'            => 'id, webViewLink, webContentLink',
            'supportsAllDrives' => true,
        ]);

        $fileId = $uploadedFile->getId();

        // Berikan akses baca publik (anyone with link) agar bisa tampil di dashboard SDM
        try {
            $permission = new Permission([
                'type' => 'anyone',
                'role' => 'reader',
            ]);
            $drive->permissions->create($fileId, $permission, ['supportsAllDrives' => true]);
        } catch (\Exception $e) {
            error_log('GoogleDriveService Permission Warning: ' . $e->getMessage());
        }

        $isImage = $mimeType && strpos($mimeType, 'image/') === 0;
        $directUrl = $isImage
            ? "https://drive.google.com/thumbnail?id={$fileId}&sz=w1200"
            : "https://drive.google.com/file/d/{$fileId}/view";

        return [
            'success'       => true,
            'file_id'       => $fileId,
            'url'           => $directUrl,
            'web_view_link' => $uploadedFile->getWebViewLink() ?: "https://drive.google.com/file/d/{$fileId}/view",
        ];
    }

    /**
     * Hapus file dari Google Drive berdasarkan ID atau URL Google Drive.
     */
    public function deleteFile(string $fileIdOrUrl): bool
    {
        $fileId = self::extractFileId($fileIdOrUrl);
        if (!$fileId) {
            return false;
        }

        try {
            $this->getDrive()->files->delete($fileId, ['supportsAllDrives' => true]);
            return true;
        } catch (\Exception $e) {
            error_log('GoogleDriveService Delete Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ekstrak Google Drive File ID dari URL atau ID mentah.
     */
    public static function extractFileId(string $fileIdOrUrl): ?string
    {
        if (empty($fileIdOrUrl)) {
            return null;
        }
        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $fileIdOrUrl, $m)) {
            return $m[1];
        }
        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $fileIdOrUrl, $m)) {
            return $m[1];
        }
        if (preg_match('/^[a-zA-Z0-9_-]{20,}$/', $fileIdOrUrl)) {
            return $fileIdOrUrl;
        }
        return null;
    }
}
