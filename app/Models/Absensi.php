<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi';
    protected $fillable = [
        'siswa_id',
        'lembaga_sekolah_id',
        'tanggal_masuk',
        'tanggal_keluar',
        'status_kehadiran',
        'terlambat',
        'lebih_cepat',
        'keterangan',
        'dokumen',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            if (auth()->user()->role->name == 'Administrator' || auth()->user()->role->name == 'ajb') {
                $model->lembaga_sekolah_id = session('lembaga')['id'];
            } else{
                $model->lembaga_sekolah_id = auth()->check() ? auth()->user()->lembaga_sekolah_id : 1;
            }
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    function rawPayloadInsert($request)
    {
        $payload['siswa_id']                = $request->siswa_id;
        $payload['tanggal_masuk']           = $request->tanggal_masuk;
        $payload['status_kehadiran']        = $request->status_kehadiran;
        $payload['terlambat']               = $request->terlambat;
        $payload['keterangan']               = $request->keterangan;
        return $payload;
    }
    function rawPayloadUpdate($request , $data)
    {
        $payload['tanggal_keluar']          = $request->tanggal_keluar   ?? $data->tanggal_keluar;
        $payload['lebih_cepat']             = $request->lebih_cepat      ?? $data->lebih_cepat;
        return $payload;
    }
    
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    function snapshot(){
        return $this->hasMany(AbsensiSnapshot::class, 'absensi_id');
    }
    
    
}
