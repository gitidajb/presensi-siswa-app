<?php

namespace App\Http\Controllers;

use App\Services\Core\ImageUploadService;
use Illuminate\Http\Request;

/**
 * Menyajikan file dari disk media (khususnya Google Drive yang tidak punya URL langsung).
 *
 *   GET /media/{path}                       -> tampil langsung (foto di <img>)
 *   GET /media/{path}?download=1&name=Surat -> unduh file asli (bukan zip)
 */
class MediaController extends Controller
{
    public function show(Request $request, string $path, ImageUploadService $files)
    {
        $response = $request->boolean('download')
            ? $files->download($path, $request->query('name'))
            : $files->show($path);

        abort_if($response === null, 404);

        return $response;
    }
}
