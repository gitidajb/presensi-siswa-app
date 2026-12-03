<?php

namespace App\Services\Core;

use App\Services\GoogleDriveService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Service upload FILE & FOTO untuk semua module. Validasi ditangani FormRequest.
 *
 *   $path = $this->photos->upload($request->file('avatar'), 'users/avatar');
 *
 *  - Foto (JPG/PNG/WEBP) : diperkecil dimensinya (rasio tetap, tanpa crop, tanpa memperbesar),
 *                          lalu dikompres sampai ukuran file <= target (default 500 KB),
 *                          orientasi EXIF dikoreksi, metadata (GPS dkk.) terbuang, format tetap.
 *  - File lain           : langsung diunggah apa adanya.
 *  - Nama file di storage : ULID acak.
 *
 * LOKASI PENYIMPANAN diganti lewat 1 konfigurasi (.env):
 *
 *    MEDIA_DISK=public    # disk Laravel biasa (public / s3 / sftp / ...)  -> DB menyimpan "users/avatar/xxx.jpg"
 *    MEDIA_DISK=google    # Google Drive lewat GoogleDriveService          -> DB menyimpan "gdrive:<id file>"
 *
 * Target ukuran foto (opsional, .env):
 *
 *    MEDIA_TARGET_KB=500  # 0 = tanpa batas ukuran (hanya resize dimensi)
 *
 * Kedua nilai dibaca dari config/filesystems.php:
 *
 *    'media_disk'      => env('MEDIA_DISK', 'public'),
 *    'media_target_kb' => (int) env('MEDIA_TARGET_KB', 500),
 *
 * Nilai di DB menentukan tempat file, bukan MEDIA_DISK saat ini. Karena itu foto lama
 * ("users/avatar/xxx.jpg", di disk lokal) tetap tampil setelah MEDIA_DISK diganti ke google.
 *
 * Folder di Drive: <google.root>/<direktori>, mis. assets/users/avatar (root default "assets",
 * bisa diganti lewat config('google.root')).
 *
 * Google Drive tidak punya URL langsung untuk <img>, jadi url() mengarah ke route "media.show"
 * yang meneruskan file apa adanya (bukan zip). download() juga selalu mengirim file asli (bukan zip).
 */
class ImageUploadService
{
    /** Disk bila config('filesystems.media_disk') tidak diatur, sekaligus disk untuk file lama / gambar bawaan. */
    public const FALLBACK_DISK  = 'public';
    /** Nilai MEDIA_DISK yang berarti Google Drive. */
    public const DRIVE_DISK     = 'google';
    /** Awalan nilai di DB untuk file yang tersimpan di Google Drive. */
    public const DRIVE_PREFIX   = 'gdrive:';
    /** Gambar bawaan bila path kosong; tidak pernah dihapus. Selalu dibaca dari disk "public" aplikasi. */
    public const DEFAULT_AVATAR = 'avatar/user.png';

    /** Foto lebih besar dari ini diperkecil (rasio tetap). Foto yang lebih kecil dibiarkan. */
    public const MAX_WIDTH  = 1280;
    public const MAX_HEIGHT = 1280;

    /** Kualitas awal JPEG/WEBP, lalu diturunkan bertahap sampai MIN_QUALITY bila ukuran masih di atas target. */
    public const QUALITY     = 85;
    public const MIN_QUALITY = 55;

    /** Target ukuran foto hasil (KB) bila config('filesystems.media_target_kb') tidak diatur. */
    public const DEFAULT_TARGET_KB = 500;

    /** Dimensi tidak akan diperkecil lagi di bawah sisi terpanjang ini saat mengejar target ukuran. */
    public const MIN_SIDE = 300;

    /** Nama ukuran -> sisi terpanjang maksimal (piksel). Dipakai sebagai argumen ketiga upload(). */
    public const SIZES = ['avatar' => 400, 'thumbnail' => 1080, 'photo' => 1280, 'banner' => 1920];

    /**
     * Simpan satu file. Mengembalikan nilai untuk disimpan di DB:
     * path relatif disk ("users/avatar/01hx....jpg") atau "gdrive:<id>" bila MEDIA_DISK=google.
     *
     * $size (opsional) = sisi terpanjang maksimal foto dalam piksel, rasio tetap, tanpa crop:
     *   - int      : upload($file, 'news', 800)
     *   - nama     : upload($file, 'users/avatar', 'avatar')  -> lihat SIZES (avatar 400, thumbnail 1080, photo 1280, banner 1920)
     *   - null     : MAX_WIDTH x MAX_HEIGHT (1280)
     * Foto yang sudah lebih kecil dari batas tidak diperbesar.
     */
    public function upload(UploadedFile $file, string $directory, int|string|null $size = null): string
    {
        $directory = date('Y').'/'.trim(str_replace('\\', '/', $directory), '/');

        [$content, $extension] = $this->prepare($file, $this->maxSide($size));

        $name = strtolower((string) Str::ulid()) . '.' . $extension;

        if ($this->usesDrive()) {
            try {
                return $this->uploadToDrive($content, $directory, $name);
            } catch (\Throwable $e) {
                // Drive gagal (token kedaluwarsa, kuota, jaringan, dll.) -> simpan ke disk lokal.
                // uploadToDrive() sudah me-report() error aslinya.
                Log::warning('Upload ke Google Drive gagal, dialihkan ke penyimpanan lokal: ' . $e->getMessage());
            }
        }

        return $this->storeLocal($content, $directory, $name);
    }

    /** Simpan ke disk lokal. Bila MEDIA_DISK=google, dipakai disk "public" sebagai cadangan. */
    protected function storeLocal(string $content, string $directory, string $name): string
    {
        $path = ($directory !== '' ? $directory . '/' : '') . $name;

        // Visibility mengikuti konfigurasi disk (config/filesystems.php), bukan dipaksa di sini.
        if (!$this->disk()->put($path, $content)) {
            throw new \RuntimeException('File tidak dapat disimpan ke penyimpanan.');
        }

        return $path;
    }

    /** Hapus file. Aman dipanggil dengan null / path kosong / gambar bawaan. */
    public function delete(?string $path): bool
    {
        $path = $this->normalizePath($path);

        if ($path === null || $this->isDefault($path)) {
            return false;
        }

        try {
            if ($this->isDrivePath($path)) {
                app(GoogleDriveService::class)->delete($this->driveId($path));

                return true;
            }

            $disk = $this->disk();

            return $disk->exists($path) && $disk->delete($path);
        } catch (\Throwable $e) {
            report($e);   // gagal menghapus file lama tidak boleh menggagalkan request

            return false;
        }
    }

    /**
     * URL untuk ditampilkan di <img> / link. Path kosong -> gambar bawaan (null bila $default null).
     */
    public function url(?string $path, ?string $default = self::DEFAULT_AVATAR): ?string
    {
        $path = $this->normalizePath($path);

        if ($path === null) {
            return $default ? Storage::disk(self::FALLBACK_DISK)->url(ltrim($default, '/')) : null;
        }

        if ($this->isDefault($path)) {
            return Storage::disk(self::FALLBACK_DISK)->url($path);
        }

        if ($this->isDrivePath($path)) {
            return route('media.show', ['path' => $path]);
        }

        return $this->disk()->url($path);
    }

    /** Isi file (binary) untuk keperluan server-side, mis. cetak kartu / PDF. Null bila tidak ada. */
    public function read(?string $path): ?string
    {
        $path = $this->normalizePath($path);

        if ($path === null) {
            return null;
        }

        try {
            if ($this->isDrivePath($path)) {
                return $this->driveFile($path)['content'] ?? null;
            }

            $disk = $this->disk();

            return $disk->exists($path) ? $disk->get($path) : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Response unduhan: file asli apa adanya (bukan zip), baik dari disk lokal maupun Google Drive.
     * $downloadName opsional (nama untuk pengguna); ekstensi otomatis mengikuti file. Null bila tidak ditemukan.
     *
     * @return \Symfony\Component\HttpFoundation\Response|null
     */
    public function download(?string $path, ?string $downloadName = null)
    {
        $path = $this->normalizePath($path);

        if ($path === null) {
            return null;
        }

        try {
            if ($this->isDrivePath($path)) {
                $file = $this->driveFile($path);

                return $file ? $this->driveResponse($file, 'attachment', $downloadName) : null;
            }

            $disk = $this->disk();

            if (!$disk->exists($path)) {
                return null;
            }

            return $disk->download($path, $downloadName ? $this->safeDownloadName($downloadName, $path) : basename($path));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Response tampil langsung di browser (inline), Content-Type sesuai file.
     * Nama file berupa ULID, jadi isinya tidak pernah berubah -> aman di-cache lama.
     *
     * @return \Symfony\Component\HttpFoundation\Response|null
     */
    public function show(?string $path)
    {
        $path = $this->normalizePath($path);

        if ($path === null) {
            return null;
        }

        try {
            if ($this->isDrivePath($path)) {
                $file = $this->driveFile($path);

                return $file ? $this->driveResponse($file, 'inline') : null;
            }

            $disk = $this->disk();

            if (!$disk->exists($path)) {
                return null;
            }

            return $disk->response($path, null, ['Cache-Control' => 'public, max-age=31536000, immutable']);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Nama disk aktif (config('filesystems.media_disk'), default "public"). */
    public function diskName(): string
    {
        return (string) (config('filesystems.media_disk') ?: self::FALLBACK_DISK);
    }

    /* ------------------------------------------------------------------
     | Kompatibilitas kode lama (StudentRequest). Validasi tetap tugas FormRequest;
     | hapus dua method ini setelah request memakai aturan sendiri.
     * ------------------------------------------------------------------ */

    public function rules(bool $required = false, ?int $maxKb = null): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . ($maxKb ?? 5120)];
    }

    public function messages(string $field = 'avatar', string $label = 'Foto', ?int $maxKb = null): array
    {
        $maxMb = round(($maxKb ?? 5120) / 1024, 1);

        return [
            "$field.required" => "$label wajib diunggah.",
            "$field.file"     => "$label harus berupa file.",
            "$field.uploaded" => "$label gagal diunggah. Ukuran file mungkin melebihi batas server.",
            "$field.image"    => "$label harus berupa gambar.",
            "$field.mimes"    => "$label harus berformat JPG, JPEG, PNG, WEBP.",
            "$field.max"      => "Ukuran $label maksimal {$maxMb} MB.",
        ];
    }

    /* ------------------------------------------------------------------
     | Google Drive
     * ------------------------------------------------------------------ */

    protected function usesDrive(): bool
    {
        return $this->diskName() === self::DRIVE_DISK;
    }

    protected function isDrivePath(string $path): bool
    {
        return str_starts_with($path, self::DRIVE_PREFIX);
    }

    protected function driveId(string $path): string
    {
        return substr($path, strlen(self::DRIVE_PREFIX));
    }

    /** Upload ke <google.root>/<direktori>; mengembalikan "gdrive:<id>". */
    protected function uploadToDrive(string $content, string $directory, string $name): string
    {
        $google = app(GoogleDriveService::class);
        $folder = trim((string) config('google.root', 'assets') . '/' . $directory, '/');
        $mime   = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'application/octet-stream';
        $key    = 'gdrive.folder.' . md5($folder);

        $lastError = null;

        // ID folder di-cache agar tidak mencari folder di tiap upload. Bila folder sudah dihapus di Drive,
        // cache dibuang dan dicoba sekali lagi.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $folderId = Cache::rememberForever($key, fn() => $google->getOrCreatePath($folder));
                $uploaded = $google->uploadContent($content, $name, $mime, $folderId);

                return self::DRIVE_PREFIX . $uploaded['id'];
            } catch (\Throwable $e) {
                Cache::forget($key);
                $lastError = $e;
            }
        }

        report($lastError);

        throw new \RuntimeException('File tidak dapat disimpan ke Google Drive: ' . $lastError->getMessage());
    }

    /**
     * Ambil file dari Drive. Hanya melayani file buatan service ini (nama ULID.ext), supaya route media
     * tidak bisa dipakai membaca file lain di Drive pemilik akun.
     *
     * @return array{content:string,name:string,mime:string}|null
     */
    protected function driveFile(string $path): ?array
    {
        $id = $this->driveId($path);

        if (!preg_match('/^[A-Za-z0-9_-]{10,}$/', $id)) {
            return null;
        }

        $file = app(GoogleDriveService::class)->fetch($id);

        if ($file === null || !preg_match('/^[0-9a-z]{26}\.[a-z0-9]+$/i', (string) $file['name'])) {
            return null;
        }

        return $file;
    }

    protected function driveResponse(array $file, string $disposition, ?string $downloadName = null)
    {
        $name = $downloadName ? $this->safeDownloadName($downloadName, $file['name']) : $file['name'];

        // Selain gambar, selalu diunduh (tidak dirender di browser)
        if (!str_starts_with($file['mime'], 'image/')) {
            $disposition = 'attachment';
        }

        $headers = [
            'Content-Type'           => $file['mime'],
            'Content-Disposition'    => HeaderUtils::makeDisposition($disposition, $name, Str::ascii($name)),
            'Content-Length'         => (string) strlen($file['content']),
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($disposition === 'inline') {
            $headers['Cache-Control'] = 'public, max-age=31536000, immutable';
        }

        return response($file['content'], 200, $headers);
    }

    /* ------------------------------------------------------------------
     | Internal
     * ------------------------------------------------------------------ */

    /** Disk Laravel untuk file lokal. Bila MEDIA_DISK=google, file lama tetap dibaca dari disk "public". */
    protected function disk()
    {
        $name = $this->diskName();

        return Storage::disk($name === self::DRIVE_DISK ? self::FALLBACK_DISK : $name);
    }

    /** @return array{0:string,1:string} [isi file, ekstensi]; foto sudah diperkecil & dikompres. */
    protected function prepare(UploadedFile $file, int $maxSide): array
    {
        $type = $this->imageType($file);

        if ($type !== null && class_exists(\Intervention\Image\ImageManager::class)) {
            return [$this->resize($file, $type, $maxSide), $type];
        }

        $extension = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $file->getClientOriginalExtension())) ?: 'bin';

        return [$file->get(), $extension];
    }

    /** 'jpg' | 'png' | 'webp' bila isi file memang gambar tersebut, selain itu null (diperlakukan file biasa). */
    protected function imageType(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getRealPath());

        return [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    }

    /**
     * Perkecil dimensi (rasio tetap, tidak pernah memperbesar), lalu encode ke format aslinya
     * dan kejar target ukuran file:
     *   1. JPG/WEBP : turunkan kualitas bertahap (85 -> 75 -> 65 -> 55)
     *   2. Masih di atas target (atau PNG, yang lossless) : perkecil dimensi 15% per langkah,
     *      berhenti di MIN_SIDE agar foto tidak jadi terlalu kecil.
     * Contoh: foto 2 MB menjadi <= 500 KB.
     */
    protected function resize(UploadedFile $file, string $type, int $maxSide): string
    {
        $image = Image::read($file->getRealPath());   // orientasi EXIF dikoreksi otomatis
        $image->scaleDown($maxSide, $maxSide);

        $limit   = $this->targetBytes();
        $quality = self::QUALITY;
        $encoded = $this->encode($image, $type, $quality);

        for ($i = 0; $i < 15 && strlen($encoded) > $limit; $i++) {
            if ($type !== 'png' && $quality > self::MIN_QUALITY) {
                $quality = max(self::MIN_QUALITY, $quality - 10);
            } else {
                $width  = (int) round($image->width() * 0.85);
                $height = (int) round($image->height() * 0.85);

                if (max($width, $height) < self::MIN_SIDE) {
                    break;   // sudah sekecil yang diizinkan; terima hasil terbaik
                }

                $image->scaleDown($width, $height);
            }

            $encoded = $this->encode($image, $type, $quality);
        }

        return $encoded;
    }

    protected function encode($image, string $type, int $quality): string
    {
        return (string) match ($type) {
            'png'   => $image->toPng(),
            'webp'  => $image->toWebp($quality),
            default => $image->toJpeg($quality),
        };
    }

    /** Target ukuran foto hasil dalam byte. MEDIA_TARGET_KB=0 -> tanpa batas. */
    protected function targetBytes(): int
    {
        $kb = (int) config('filesystems.media_target_kb', self::DEFAULT_TARGET_KB);

        return $kb > 0 ? $kb * 1024 : PHP_INT_MAX;
    }

    protected function maxSide(int|string|null $size): int
    {
        if (is_int($size) && $size > 0) {
            return $size;
        }

        return self::SIZES[$size] ?? min(self::MAX_WIDTH, self::MAX_HEIGHT);
    }

    protected function safeDownloadName(string $name, string $path): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/', '_', $name));
        $ext  = pathinfo($path, PATHINFO_EXTENSION);

        if ($name === '') {
            return basename($path);
        }

        return ($ext !== '' && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== strtolower($ext))
            ? $name . '.' . $ext
            : $name;
    }

    protected function normalizePath(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        // di DB bisa tersimpan "storage/xxx", "media/xxx", atau URL penuh; ambil path relatifnya
        $path = preg_replace('#^https?://[^/]+/#i', '', $path);
        $path = ltrim(preg_replace('#^/?(storage|media)/#', '', $path), '/');
        $path = strtok($path, '?');   // buang query string bila ada

        return ($path === '' || $path === false || str_contains($path, '..')) ? null : $path;
    }

    protected function isDefault(string $path): bool
    {
        return in_array(strtolower($path), [self::DEFAULT_AVATAR, 'avatar/default.png'], true);
    }
}
