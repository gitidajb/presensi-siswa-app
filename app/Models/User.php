<?php

namespace App\Models;

use App\Models\Sys\Role;
use App\Support\Rbac;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use SoftDeletes, HasRoles;

    protected $fillable = [
        'id',
        'role_id',
        'school_institution_id',
        'personnel_id',
        'username',
        'name',
        'email',
        'phone_number',
        'gender',
        'status',
        'email_verified_at',
        'password',
        'avatar',
        'remember_token',
        'created_by',
        'updated_by',
        'deleted_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    // Jangan pernah ikut ter-serialize ke JSON (endpoint edit mengembalikan model ini)
    protected $hidden = [
        'password',
        'remember_token',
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
        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
        // RBAC: samakan role spatie dengan users.role_id
        static::saved(function ($model) {
            if ($model->wasRecentlyCreated || $model->wasChanged('role_id')) {
                Rbac::syncUser($model);
            }
        });
    }

    /**
     * Tabel users tidak punya kolom "name". Nama tampilan diambil dari data
     * personnel (guru/staff) bila terhubung, jika tidak pakai username.
     */
    public function getNameAttribute($value = null): string
    {
        return $this->personnel?->name ?? $this->username ?? '';
    }

    /** URL foto profile (mengikuti MEDIA_DISK: lokal / Google Drive / S3). Foto kosong -> foto bawaan. */
    public function getAvatarUrlAttribute(): string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->avatar);
    }

    // PAYLOAD HELPERS
    public static function rawPayloadInsert($request)
    {
        return [
            'username'              => $request->username,
            'email'                 => $request->email,
            'phone_number'          => $request->phone_number ?: null,
            'gender'                => $request->gender ?? 'male',
            'role_id'               => $request->role_id,
            'password'              => bcrypt($request->password),
            'personnel_id'          => $request->personnel_id ?: null,
            'status'                => $request->status ?? 'active',
            'avatar'                => 'avatar/user.png', // diganti service bila ada upload
            // selalu lembaga aktif, bukan dari input form
            'school_institution_id' => session('lembaga')['id'] ?? auth()->user()?->school_institution_id ?? 1,
        ];
    }

    public static function rawPayloadUpdate($request, $data)
    {
        return [
            'username'              => $request->username ?? $data->username,
            'email'                 => $request->email ?? $data->email,
            'phone_number'          => $request->has('phone_number') ? ($request->phone_number ?: null) : $data->phone_number,
            'gender'                => $request->gender ?? $data->gender,
            'role_id'               => $request->role_id ?? $data->role_id,
            'password'              => $request->filled('password') ? bcrypt($request->password) : $data->password,
            // form selalu mengirim personnel_id; kosong = lepaskan tautan
            'personnel_id'          => $request->has('personnel_id') ? ($request->personnel_id ?: null) : $data->personnel_id,
            'status'                => $request->status ?? $data->status,
            'avatar'                => $data->avatar,
            'school_institution_id' => $data->school_institution_id,
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // RELATIONS
    public function schoolInstitution()
    {
        return $this->belongsTo(\App\Models\Sys\SchoolInstitution::class, 'school_institution_id', 'id');
    }

    public function personnel()
    {
        return $this->belongsTo(\App\Models\Edu\Personnel::class, 'personnel_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');
    }
}