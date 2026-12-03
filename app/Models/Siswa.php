<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use HasFactory;

    // Nama tabel yang digunakan oleh model ini
    protected $table = 'siswa';

    // Kolom-kolom yang dapat diisi secara massal (mass assignment)
    protected $fillable = [
        'lembaga_sekolah_id',
        'nama_lengkap',
        'nomor_induk_siswa',
        'kode_siswa',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'jenis_kelamin',
        'no_telepon',
        'email',
        'nama_ibu',
        'nama_bpk',
        'kelas_id',
        'avatar',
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
        $payload['nama_lengkap']        = $request->nama_lengkap;
        $payload['nomor_induk_siswa']   = $request->nomor_induk_siswa;
        $payload['kode_siswa']          = $request->kode_siswa;
        $payload['tempat_lahir']        = $request->tempat_lahir;
        $payload['tanggal_lahir']       = $request->tanggal_lahir;
        $payload['alamat']              = $request->alamat;
        $payload['jenis_kelamin']       = $request->jenis_kelamin;
        $payload['no_telepon']          = $request->no_telepon;
        $payload['email']               = $request->email;
        $payload['nama_ibu']            = $request->nama_ibu;
        $payload['nama_bpk']            = $request->nama_bpk;
        $payload['kelas_id']            = $request->kelas_id;
        $payload['avatar']              = $request->avatar;
        return $payload;
    }

    function rawPayloadImport($data)
    {
        $payload['lembaga_sekolah_id']  = session('lembaga')['id'];
        $payload['nama_lengkap']        = $data['nama_lengkap'];
        $payload['nomor_induk_siswa']   = $data['nomor_induk_siswa'];
        $payload['kode_siswa']          = $data['kode_siswa'];
        $payload['tempat_lahir']        = $data['tempat_lahir'];
        $payload['tanggal_lahir']       = $data['tanggal_lahir'];
        $payload['alamat']              = $data['alamat'];
        $payload['jenis_kelamin']       = $data['jenis_kelamin'];
        $payload['no_telepon']          = $data['no_telepon'];
        $payload['email']               = $data['email'];
        $payload['nama_ibu']            = $data['nama_ibu'];
        $payload['nama_bpk']            = $data['nama_bpk'];
        $payload['kelas_id']            = $data['kelas_id'];
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['nama_lengkap']        = $request->nama_lengkap ?? $data->nama_lengkap;
        $payload['nomor_induk_siswa']   = $request->nomor_induk_siswa ?? $data->nomor_induk_siswa;
        $payload['kode_siswa']          = $request->kode_siswa ?? $data->kode_siswa;
        $payload['tempat_lahir']        = $request->tempat_lahir ?? $data->tempat_lahir;
        $payload['tanggal_lahir']       = $request->tanggal_lahir ?? $data->tanggal_lahir;
        $payload['alamat']              = $request->alamat ?? $data->alamat;
        $payload['jenis_kelamin']       = $request->jenis_kelamin ?? $data->jenis_kelamin;
        $payload['no_telepon']          = $request->no_telepon ?? $data->no_telepon;
        $payload['email']               = $request->email ?? $data->email;
        $payload['nama_ibu']            = $request->nama_ibu ?? $data->nama_ibu;
        $payload['nama_bpk']            = $request->nama_bpk ?? $data->nama_bpk;
        $payload['kelas_id']            = $request->kelas_id ?? $data->kelas_id;
        $payload['avatar']              = $request->avatar ?? $data->avatar;

        return $payload;
    }


     /**
     * Relasi ke model `User` (Wali Kelas)
     * Satu kelas memiliki satu wali kelas (Many-to-One)
     */
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    function lembaga()
    {
        return $this->belongsTo(LembagaSekolah::class, 'lembaga_sekolah_id');    
    }

    function absensi(){
        return $this->belongsTo(Absensi::class, 'id', 'siswa_id'); 
    }

    function absensiToDay()
    {
        return $this->belongsTo(Absensi::class, 'id', 'siswa_id')->whereDate('created_at', now()->toDateString()); 
    }
    function absensis()
    {
        return $this->hasMany(Absensi::class, 'siswa_id','id'); 
    }
}
