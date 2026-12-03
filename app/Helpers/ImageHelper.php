<?php

namespace App\Helpers;

// use Image;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ImageHelper
{
    /**
     * Resize and save an image
     *
     * @param string $imagePath Path to the original image
     * @param int $width Desired width
     * @param int $height Desired height
     * @param string $savePath Path to save the resized image
     * @return string|bool The saved image path or false on failure
     */
    public static function resizeImage($imagePath, $width, $height, $savePath)
    {
        try {

            $image = Image::read($imagePath);
            // Resize image

            $image->resize(300, 300, function ($constraint) {
                $constraint->aspectRatio();
            })->save(storage_path('/' . $savePath));        
            


            // Membaca dan me-resize gambar menggunakan Intervention Image
            // $image = Image::make($imagePath)->resize($width, $height, function ($constraint) {
            //     $constraint->aspectRatio(); // Menjaga rasio gambar
            // });

            // Membuat direktori jika belum ada
            // if (!File::isDirectory(dirname($savePath))) {
            //     File::makeDirectory(dirname($savePath), 0755, true);
            // }

            // // Menyimpan gambar yang sudah diresize
            // $image->save($savePath);

            // Storage::put($savePath, $image);
            return $savePath;
        } catch (\Exception $e) {
            // Handle error jika terjadi kesalahan
            return false;
        }
    }

    /**
     * Crop and save an image
     *
     * @param string $imagePath Path to the original image
     * @param int $width Desired width after cropping
     * @param int $height Desired height after cropping
     * @param string $savePath Path to save the cropped image
     * @return string|bool The saved image path or false on failure
     */
    public static function cropImage($imagePath, $width, $height, $savePath)
    {
        try {
            // Membaca dan memotong gambar menggunakan Intervention Image
            $image = Image::make($imagePath)->crop($width, $height);

            // Membuat direktori jika belum ada
            if (!File::isDirectory(dirname($savePath))) {
                File::makeDirectory(dirname($savePath), 0755, true);
            }

            // Menyimpan gambar yang sudah dipotong
            $image->save($savePath);

            return $savePath;
        } catch (\Exception $e) {
            // Handle error jika terjadi kesalahan
            return false;
        }
    }
}
