<?php

namespace App\Services;

use App\Models\GoogleToken;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;


class GoogleDriveService
{
    public function client(): Client
    {
        $client = new Client();

        $client->setAuthConfig(config('google.credentials'));

        $client->setAccessType('offline');

        $client->setPrompt('consent');

        $client->setIncludeGrantedScopes(true);

        $client->setScopes([
            Drive::DRIVE
        ]);

        $client->setRedirectUri(config('google.redirect'));

        return $client;
    }


    /**
     * Drive yang siap dipakai. Token diambil dari database; bila hilang dipulihkan dari file cadangan / .env.
     * Access token yang kedaluwarsa diperbarui otomatis memakai refresh token dan disimpan kembali.
     */
    public function drive(): Drive
    {
        $row = $this->token();

        if (!$row) {
            throw new \Exception(
                'Google belum dihubungkan (tidak ada token di database, file cadangan, maupun .env). '
                . 'Hubungkan lewat /google/login.'
            );
        }

        $client = $this->client();
        $client->setAccessToken($this->decodeToken($row));

        if ($client->isAccessTokenExpired()) {
            $this->refreshToken($client, $row);
        }

        return new Drive($client);
    }

    /** Cek koneksi nyata ke Drive (sekaligus memicu refresh token). Mengembalikan akun yang terhubung. */
    public function ping(): array
    {
        $about = $this->drive()->about->get(['fields' => 'user(emailAddress,displayName),storageQuota(limit,usage)']);
        $user  = $about->getUser();
        $quota = $about->getStorageQuota();

        return [
            'email' => $user?->getEmailAddress(),
            'name'  => $user?->getDisplayName(),
            'usage' => $quota?->getUsage(),
            'limit' => $quota?->getLimit(),
        ];
    }

    /** Simpan token (hasil login / refresh) ke database DAN file cadangan. */
    public function persistToken(array $token): GoogleToken
    {
        $row = GoogleToken::first() ?: new GoogleToken();

        $created = (int) ($token['created'] ?? time());

        $row->fill([
            'access_token'  => json_encode($token),
            'refresh_token' => $token['refresh_token'] ?? $row->refresh_token,
            'expires_at'    => Carbon::createFromTimestamp($created)->addSeconds((int) ($token['expires_in'] ?? 3600)),
        ])->save();

        $this->backupToken($token);

        return $row;
    }

    /** Baris token yang dapat dipakai; bila database kosong / tanpa refresh token, coba dipulihkan. */
    protected function token(): ?GoogleToken
    {
        $row = GoogleToken::first();

        if ($row && $row->refresh_token) {
            return $row;
        }

        return $this->restoreToken() ?? $row;
    }

    protected function decodeToken(GoogleToken $row): array
    {
        $token = json_decode((string) $row->access_token, true);

        if (!is_array($token) || !isset($token['access_token'])) {
            // Hanya refresh token yang ada -> anggap access token sudah kedaluwarsa agar langsung di-refresh.
            $token = ['access_token' => '-', 'created' => 0, 'expires_in' => 0];
        }

        if (empty($token['refresh_token'])) {
            $token['refresh_token'] = $row->refresh_token;
        }

        return $token;
    }

    protected function refreshToken(Client $client, GoogleToken $row): void
    {
        $refreshToken = $row->refresh_token ?: $client->getRefreshToken();

        if (!$refreshToken) {
            throw new \Exception('Refresh token Google tidak tersimpan. Hubungkan ulang lewat /google/login.');
        }

        try {
            $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);
        } catch (\Throwable $e) {
            throw new \Exception(
                'Gagal memperbarui token Google: ' . $e->getMessage()
                . ' (bila invalid_grant: refresh token dicabut / kedaluwarsa, hubungkan ulang lewat /google/login)',
                0,
                $e
            );
        }

        // Jangan menimpa token lama dengan payload error.
        if (!is_array($token) || isset($token['error'])) {
            $reason = is_array($token)
                ? trim(($token['error'] ?? '') . ' ' . ($token['error_description'] ?? ''))
                : 'respon tidak valid';

            throw new \Exception("Refresh token Google ditolak ({$reason}). Hubungkan ulang lewat /google/login.");
        }

        // Respon refresh biasanya tanpa refresh_token baru: pertahankan yang lama.
        $token['refresh_token'] = $token['refresh_token'] ?? $refreshToken;

        $this->persistToken($token);
        $client->setAccessToken($token);
    }

    /** Pulihkan token dari file cadangan, lalu dari GOOGLE_DRIVE_REFRESH_TOKEN di .env. */
    protected function restoreToken(): ?GoogleToken
    {
        $token = null;
        $file  = config('google.token_backup');

        if ($file && is_file($file)) {
            $data = json_decode((string) file_get_contents($file), true);

            if (is_array($data) && !empty($data['refresh_token'])) {
                $token = $data;
            }
        }

        if (!$token && ($envToken = config('google.refresh_token'))) {
            $token = ['access_token' => '-', 'refresh_token' => $envToken, 'created' => 0, 'expires_in' => 0];
        }

        if (!$token) {
            return null;
        }

        Log::warning('Token Google tidak ada di database; dipulihkan dari cadangan.');

        return $this->persistToken($token);
    }

    protected function backupToken(array $token): void
    {
        $file = config('google.token_backup');

        if (!$file || empty($token['refresh_token'])) {
            return;
        }

        try {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0775, true);
            }

            file_put_contents($file, json_encode($token), LOCK_EX);
            @chmod($file, 0600);
        } catch (\Throwable $e) {
            report($e);   // gagal membuat cadangan tidak boleh menggagalkan upload
        }
    }

    public function uploadFromStorage(
        string $filePath,
        string $fileName,
        ?string $folderId = null
    ): array {

        if (!file_exists($filePath)) {
            throw new \Exception("File tidak ditemukan : {$filePath}");
        }

        $drive = $this->drive();

        $metadata = new DriveFile();

        $metadata->setName($fileName);

        if ($folderId) {
            $metadata->setParents([$folderId]);
        }

        $result = $drive->files->create(
            $metadata,
            [
                'data' => file_get_contents($filePath),
                'mimeType' => mime_content_type($filePath),
                'uploadType' => 'multipart',
                'fields' => 'id,name,mimeType,size,webViewLink'
            ]
        );

        return [
            'id' => $result->getId(),
            'name' => $result->getName(),
            'mime' => $result->getMimeType(),
            'size' => $result->getSize(),
            'url' => $result->getWebViewLink(),
        ];
    }

    /**
     * Upload file ke Google Drive
     */
    public function upload(UploadedFile $file, ?string $folderId = null): array
    {
        $drive = $this->drive();

        $driveFile = new DriveFile();

        $driveFile->setName(
            uniqid() . '_' . $file->getClientOriginalName()
        );

        if ($folderId) {
            $driveFile->setParents([$folderId]);
        }

        $result = $drive->files->create(
            $driveFile,
            [
                'data' => file_get_contents($file->getRealPath()),
                'mimeType' => $file->getMimeType(),
                'uploadType' => 'multipart',
                'fields' => 'id,name,mimeType,size,webViewLink'
            ]
        );

        return [
            'id' => $result->id,
            'name' => $result->name,
            'mime' => $result->mimeType,
            'size' => $result->size,
            'url' => $result->webViewLink,
        ];
    }

    /**
     * Download file
     */
    public function download(string $fileId): string
    {
        $drive = $this->drive();

        $response = $drive->files->get(
            $fileId,
            [
                'alt' => 'media'
            ]
        );

        return $response->getBody()->getContents();
    }

    /**
     * Hapus file
     */
    public function delete(string $fileId): bool
    {
        $drive = $this->drive();

        $drive->files->delete($fileId);

        return true;
    }


    /**
     * List semua file
     */
    public function list(int $limit = 100): array
    {
        $drive = $this->drive();

        $files = $drive->files->listFiles([
            'pageSize' => $limit,
            'fields' => 'files(id,name,mimeType,size,createdTime)'
        ]);

        $result = [];

        foreach ($files->getFiles() as $file) {

            $result[] = [

                'id' => $file->getId(),

                'name' => $file->getName(),

                'mime' => $file->getMimeType(),

                'size' => $file->getSize(),

                'created_at' => $file->getCreatedTime(),

            ];
        }

        return $result;
    }


    /**
     * Detail file
     */
    public function detail(string $fileId): array
    {
        $drive = $this->drive();

        $file = $drive->files->get(
            $fileId,
            [
                'fields' => '*'
            ]
        );

        return [

            'id' => $file->getId(),

            'name' => $file->getName(),

            'mime' => $file->getMimeType(),

            'size' => $file->getSize(),

            'parents' => $file->getParents(),

            'webViewLink' => $file->getWebViewLink(),

            'webContentLink' => $file->getWebContentLink(),

            'createdTime' => $file->getCreatedTime(),

            'modifiedTime' => $file->getModifiedTime(),

        ];
    }

    /**
     * Mencari folder berdasarkan nama
     */
    public function findFolder(string $folderName, ?string $parentId = null): ?string
    {
        $drive = $this->drive();

        $query = sprintf(
            "name='%s' and mimeType='application/vnd.google-apps.folder' and trashed=false",
            addslashes($folderName)
        );

        if ($parentId) {
            $query .= sprintf(" and '%s' in parents", $parentId);
        }

        $folders = $drive->files->listFiles([
            'q' => $query,
            'pageSize' => 1,
            'fields' => 'files(id,name)'
        ]);

        $items = $folders->getFiles();

        if (count($items) > 0) {
            return $items[0]->getId();
        }

        return null;
    }

    /**
     * Membuat folder
     */
    public function createFolder(string $folderName, ?string $parentId = null): array
    {
        $drive = $this->drive();

        $folder = new DriveFile();

        $folder->setName($folderName);

        $folder->setMimeType(
            'application/vnd.google-apps.folder'
        );

        if ($parentId) {
            $folder->setParents([$parentId]);
        }

        $created = $drive->files->create(
            $folder,
            [
                'fields' => 'id,name'
            ]
        );

        return [
            'id' => $created->getId(),
            'name' => $created->getName(),
        ];
    }


    /**
     * Cari folder, jika tidak ada maka buat.
     */
    public function getOrCreateFolder(string $folderName, ?string $parentId = null): string
    {
        $folderId = $this->findFolder($folderName, $parentId);

        if ($folderId) {
            return $folderId;
        }

        $folder = $this->createFolder($folderName, $parentId);

        return $folder['id'];
    }

    /**
     * Membuat folder bertingkat.
     *
     * Contoh:
     * Backup/Database/2026/06
     */
    public function getOrCreatePath(string $path): string
    {
        $parentId = null;

        $folders = array_filter(
            explode('/', trim($path, '/'))
        );

        foreach ($folders as $folder) {

            $parentId = $this->getOrCreateFolder(
                $folder,
                $parentId
            );
        }

        return $parentId;
    }

    /**
     * Upload isi file (binary string) ke Drive. Dipakai ImageUploadService setelah foto di-resize.
     */
    public function uploadContent(string $content, string $fileName, string $mimeType, ?string $folderId = null): array
    {
        $drive = $this->drive();

        $metadata = new DriveFile();
        $metadata->setName($fileName);

        if ($folderId) {
            $metadata->setParents([$folderId]);
        }

        $result = $drive->files->create(
            $metadata,
            [
                'data' => $content,
                'mimeType' => $mimeType,
                'uploadType' => 'multipart',
                'fields' => 'id,name,mimeType,size,webViewLink'
            ]
        );

        return [
            'id' => $result->getId(),
            'name' => $result->getName(),
            'mime' => $result->getMimeType(),
            'size' => $result->getSize(),
            'url' => $result->getWebViewLink(),
        ];
    }

    /**
     * Upload file besar (resumable, per potongan) tanpa memuat seluruh isi file ke memori.
     * $appProperties = penanda privat aplikasi, bisa dicari lagi lewat findByAppProperty().
     */
    public function uploadLargeFile(
        string $filePath,
        string $fileName,
        string $mimeType,
        ?string $folderId = null,
        array $appProperties = [],
        int $chunkSize = 8 * 1024 * 1024   // harus kelipatan 256 KB
    ): array {
        if (!is_file($filePath)) {
            throw new \Exception("File tidak ditemukan : {$filePath}");
        }

        $drive  = $this->drive();
        $client = $drive->getClient();

        $metadata = new DriveFile();
        $metadata->setName($fileName);

        if ($folderId) {
            $metadata->setParents([$folderId]);
        }

        if ($appProperties) {
            $metadata->setAppProperties($appProperties);
        }

        $client->setDefer(true);

        $status = false;
        $handle = null;

        try {
            $request = $drive->files->create($metadata, ['fields' => 'id,name,mimeType,size,webViewLink']);

            $media = new \Google\Http\MediaFileUpload($client, $request, $mimeType, null, true, $chunkSize);
            $media->setFileSize(filesize($filePath));

            $handle = fopen($filePath, 'rb');

            while (!$status && !feof($handle)) {
                $status = $media->nextChunk($this->readChunk($handle, $chunkSize));
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }

            $client->setDefer(false);
        }

        $id = is_object($status) ? $status->getId() : ($status['id'] ?? null);

        if (!$id) {
            throw new \Exception('Upload ke Google Drive tidak selesai.');
        }

        return [
            'id'   => $id,
            'name' => is_object($status) ? $status->getName() : ($status['name'] ?? $fileName),
            'size' => is_object($status) ? $status->getSize() : ($status['size'] ?? null),
            'url'  => is_object($status) ? $status->getWebViewLink() : ($status['webViewLink'] ?? null),
        ];
    }

    private function readChunk($handle, int $size): string
    {
        $data = '';

        while (!feof($handle) && strlen($data) < $size) {
            $read = fread($handle, $size - strlen($data));

            if ($read === false) {
                break;
            }

            $data .= $read;
        }

        return $data;
    }

    /** Unduh file Drive langsung ke disk (per potongan, tanpa memuat seluruh isi ke memori). Mengembalikan jumlah byte. */
    public function downloadToFile(string $fileId, string $destPath): int
    {
        $drive    = $this->drive();
        $response = $drive->files->get($fileId, ['alt' => 'media']);
        $body     = $response->getBody();

        $out = fopen($destPath, 'wb');

        if (!$out) {
            throw new \Exception("File tujuan tidak dapat dibuat: {$destPath}");
        }

        $bytes = 0;

        try {
            while (!$body->eof()) {
                $data = $body->read(1024 * 1024);

                if ($data === '') {
                    break;
                }

                $bytes += (int) fwrite($out, $data);
            }
        } finally {
            fclose($out);
        }

        return $bytes;
    }

    /** Cari semua file (di folder mana pun) yang diberi appProperties key=value oleh aplikasi ini. */
    public function findByAppProperty(string $key, string $value): array
    {
        $drive = $this->drive();

        $query = sprintf(
            "appProperties has { key='%s' and value='%s' } and trashed=false",
            addslashes($key),
            addslashes($value)
        );

        $result    = [];
        $pageToken = null;

        do {
            $response = $drive->files->listFiles([
                'q'         => $query,
                'pageSize'  => 200,
                'fields'    => 'nextPageToken,files(id,name,createdTime,parents,size)',
                'pageToken' => $pageToken,
            ]);

            foreach ($response->getFiles() as $file) {
                $result[] = [
                    'id'         => $file->getId(),
                    'name'       => $file->getName(),
                    'created_at' => $file->getCreatedTime(),
                    'parents'    => $file->getParents() ?? [],
                    'size'       => $file->getSize(),
                ];
            }

            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        return $result;
    }

    /**
     * Hapus folder bila kosong, lalu naik ke folder induknya (maks. $maxLevels tingkat).
     * Hanya folder bernama angka (tahun "2026" / bulan "11") yang boleh dihapus, supaya folder induk
     * seperti "Backup" atau "Database" tidak pernah ikut terhapus. Mengembalikan jumlah folder dihapus.
     */
    public function deleteEmptyFolderChain(string $folderId, int $maxLevels = 2): int
    {
        $drive   = $this->drive();
        $deleted = 0;

        for ($i = 0; $i < $maxLevels && $folderId; $i++) {
            $meta = $drive->files->get($folderId, ['fields' => 'id,name,mimeType,parents,trashed']);

            if ($meta->getTrashed()
                || $meta->getMimeType() !== 'application/vnd.google-apps.folder'
                || !preg_match('/^\d{2,4}$/', (string) $meta->getName())) {
                break;
            }

            $children = $drive->files->listFiles([
                'q'        => sprintf("'%s' in parents and trashed=false", $folderId),
                'pageSize' => 1,
                'fields'   => 'files(id)',
            ]);

            if (count($children->getFiles()) > 0) {
                break;
            }

            $drive->files->delete($folderId);
            $deleted++;

            $folderId = ($meta->getParents()[0] ?? null);
        }

        return $deleted;
    }

    /**
     * Ambil isi file + nama + mime. Null bila file sudah dibuang ke trash.
     * Gagal / tidak ditemukan -> Google\Service\Exception.
     */
    public function fetch(string $fileId): ?array
    {
        $drive = $this->drive();

        $meta = $drive->files->get($fileId, ['fields' => 'id,name,mimeType,trashed']);

        if ($meta->getTrashed()) {
            return null;
        }

        $response = $drive->files->get($fileId, ['alt' => 'media']);

        return [
            'content' => $response->getBody()->getContents(),
            'name'    => $meta->getName(),
            'mime'    => $meta->getMimeType(),
        ];
    }



    /**
     * Mengambil daftar foto beserta seluruh struktur folder.
     */
    public function getDrivePhotos(): array
    {
        $drive = $this->drive();

        $folders = [];
        $photos = [];
        $pageToken = null;

        do {
            $response = $drive->files->listFiles([
                'q' => "trashed = false and (mimeType contains 'image/' or mimeType = 'application/vnd.google-apps.folder')",
                'pageSize' => 1000,
                'fields' => 'nextPageToken,files(id,name,mimeType,parents)',
                'pageToken' => $pageToken,
            ]);

            foreach ($response->getFiles() as $file) {

                $item = [
                    'id' => $file->getId(),
                    'name' => $file->getName(),
                    'parents' => $file->getParents() ?? [],
                ];

                if ($file->getMimeType() === 'application/vnd.google-apps.folder') {
                    $folders[$file->getId()] = $item;
                } else {
                    $photos[] = $item;
                }
            }

            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        // Membuat path folder secara rekursif.
        $getFolderPath = function ($folderId, $visited = []) use (&$getFolderPath, &$folders) {

            if (!$folderId || !isset($folders[$folderId])) {
                return [];
            }

            if (isset($visited[$folderId])) {
                return [];
            }

            $visited[$folderId] = true;

            $folder = $folders[$folderId];

            $parentId = $folder['parents'][0] ?? null;

            $path = $parentId
                ? $getFolderPath($parentId, $visited)
                : [];

            $path[] = $folder['name'];

            return $path;
        };

        $results = [];

        foreach ($photos as $photo) {

            $folderId = $photo['parents'][0] ?? null;

            $folderPath = $folderId
                ? $getFolderPath($folderId)
                : [];

            $results[] = [
                'id' => $photo['id'],
                'name' => $photo['name'],
                'folder_id' => $folderId,
                'folder' => $folderPath
                    ? implode('/', $folderPath)
                    : null,
            ];
        }

        return $results;
    }
}