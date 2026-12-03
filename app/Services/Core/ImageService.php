<?php

namespace App\Services\Core;

use Illuminate\Http\UploadedFile;

/**
 * @deprecated Gunakan ImageUploadService. Kelas ini hanya pembungkus agar pemanggil lama tetap jalan
 *             dan ikut disk media (lokal / Google Drive / S3) tanpa kode tambahan.
 */
class ImageService
{
    protected ImageUploadService $uploader;

    public function __construct()
    {
        $this->uploader = new ImageUploadService();
    }

    /**
     * Foto: diperkecil dengan menjaga rasio. File lain: diunggah apa adanya.
     * Mengembalikan path relatif disk (simpan di DB). Argumen lama ($fileName, $width, $height, $isPrivate) diabaikan.
     */
    public function uploadFile(UploadedFile $pathFile, string $destinationPath, $fileName = null, $width = null, $height = null, $isPrivate = false): string
    {
        return $this->uploader->upload($pathFile, $destinationPath);
    }
}