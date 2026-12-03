<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use HasFactory;

    // Nama tabel yang digunakan oleh model ini
    protected $table = 'kelas';

    // Kolom-kolom yang dapat diisi secara massal (mass assignment)
    protected $fillable = [
        'lembaga_sekolah_id',
        'nama',
        'wali_kelas_id',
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
        $payload['nama']            = $request->nama;
        $payload['wali_kelas_id']   = $request->wali_kelas_id;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['nama']            = $request->nama ?? $data->nama;
        $payload['wali_kelas_id']   = $request->wali_kelas_id ?? $data->wali_kelas_id;

        return $payload;
    }


     /**
     * Relasi ke model `User` (Wali Kelas)
     * Satu kelas memiliki satu wali kelas (Many-to-One)
     */
    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    /**
     * Relasi ke model `Siswa`
     * Satu kelas memiliki banyak siswa (One-to-Many)
     */
    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }
}
