<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FontLibrary extends Model
{
    use SoftDeletes;
    protected $table = 'core_font_libraries';

    protected $fillable = [
        'name',
        'original_name',
        'file_path',
        'font_family',
        'extension',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    function normalizeFontName($originalName)
    {
        // 1. Hilangkan extension kalau masih ada
        $originalName = pathinfo($originalName, PATHINFO_FILENAME);

        // 2. Ubah huruf besar menjadi spasi + huruf besar (CamelCase → Words)
        $step1 = preg_replace('/([a-z])([A-Z])/', '$1 $2', $originalName);

        // 3. Ganti semua karakter NON huruf/angka jadi spasi
        $step2 = preg_replace('/[^A-Za-z0-9]/', ' ', $step1);

        // 4. Hilangkan spasi berlebih
        $final = preg_replace('/\s+/', ' ', $step2);

        // 5. Trim kiri–kanan
        return trim($final);
    }

    public function rawPayloadInsert($request)
    {
        $file = $request->file('font');
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $font_family = preg_replace('/[^A-Za-z0-9_\-]/', '', str_replace(' ', '_', $originalName));
        $font_family = strtolower($font_family);
        $name = $this->normalizeFontName($originalName); 

        $file_path  = uploadFile($request->file('font'), 'font_libraries', 'public');
        $extension  = $file->getClientOriginalExtension();

        $payload = [
            'name'          => $name,
            'original_name' => $originalName.'.'.$extension,
            'file_path'     => $file_path,
            'font_family'   => $font_family,
            'extension'     => $extension,
        ];

        return $payload;
    }
    
    
}
