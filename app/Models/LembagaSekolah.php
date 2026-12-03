<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LembagaSekolah extends Model
{
    use HasFactory;

    // Nama tabel yang digunakan oleh model ini
    protected $table = 'lembaga_sekolah';

    // Kolom-kolom yang dapat diisi secara massal (mass assignment)
    protected $fillable = [
        'nama_lembaga',
        'slogan',
        'tingkat',
        'nama_kepala_sekolah',
        'status',
        'logo',
        'nomor_telepon',
        'email',
        'background',
        'text_color',
        'snapshot'
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            // if (auth()->user()->role->name == 'Administrator' || auth()->user()->role->name == 'ajb') {
            //     $model->lembaga_sekolah_id = session('lembaga')['id'];
            // } else{
            //     $model->lembaga_sekolah_id = auth()->check() ? auth()->user()->lembaga_sekolah_id : 1;
            // }
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    function rawPayloadInsert($request)
    {
        $payload['nama_lembaga']            = $request->nama_lembaga;
        $payload['slogan']                  = $request->slogan;
        $payload['tingkat']                 = $request->tingkat;
        $payload['nama_kepala_sekolah']     = $request->nama_kepala_sekolah;
        $payload['nomor_telepon']           = $request->nomor_telepon;
        $payload['email']                   = $request->email;
        $payload['status']                  = $request->status;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['nama_lembaga']            = $request->nama_lembaga ?? $data->nama_lembaga;
        $payload['slogan']                  = $request->slogan ?? $data->slogan;
        $payload['tingkat']                 = $request->tingkat ?? $data->tingkat;
        $payload['nama_kepala_sekolah']     = $request->nama_kepala_sekolah ?? $data->nama_kepala_sekolah;
        $payload['nomor_telepon']           = $request->nomor_telepon ?? $data->nomor_telepon;
        $payload['email']                   = $request->email ?? $data->email;
        $payload['status']                  = $request->status ?? $data->status;

        return $payload;
    }


    function users() 
    {
        return $this->hasMany(User::class);    
    }

    function kelas() 
    {
        return $this->hasMany(Kelas::class);    
    }
    function jadwal()
    {
        return $this->hasMany(Jadwal::class);    
    }
    function siswa()
    {
        return $this->hasMany(Siswa::class);    
    }
    function roles()
    {
        return $this->hasMany(Roles::class);    
    }
}
