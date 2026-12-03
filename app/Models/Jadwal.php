<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $table = 'jadwal';
    protected $fillable = [
        'lembaga_sekolah_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'status',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['hari']            = $request->hari ?? $data->hari;
        $payload['jam_mulai']       = $request->jam_mulai ?? $data->jam_mulai;
        $payload['jam_selesai']     = $request->jam_selesai ?? $data->jam_selesai;
        $payload['status']          = $request->status ?? $data->status;
        return $payload;
    }
}
