<?php

namespace App\Models\Sys;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Roles extends Authenticatable
{
    protected $table = 'roles';

    protected $fillable = [
        'lembaga_sekolah_id',
        'name'
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            // cek apakah sedang dijalankan dari console (seeder, artisan)
            if (app()->runningInConsole()) {
                $model->created_by = 1;
                $model->lembaga_sekolah_id = 1;
            } else {
                $model->created_by = auth()->check() ? auth()->user()->id : 1;
                if (auth()->check() && in_array(auth()->user()->role->name, ['Administrator', 'ajb'])) {
                    $model->lembaga_sekolah_id = session('lembaga')['id'] ?? 1;
                } else {
                    $model->lembaga_sekolah_id = auth()->check() ? auth()->user()->lembaga_sekolah_id : 1;
                }
            }
        });

        static::updating(function ($model) {
            $model->updated_by = app()->runningInConsole()
                ? 1
                : (auth()->check() ? auth()->user()->id : 1);
        });
    }
    
    function rawPayloadInsert($request)
    {
        $payload['name'] = $request->name;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['name'] = $request->name ?? $data->name;
        return $payload;
    }


}
