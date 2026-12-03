<?php

namespace App\Models\Edu;

use App\Models\Core\Person;
use App\Models\Core\Role;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;


class Personnel extends Model
{
    use SoftDeletes;

    protected $table = 'edu_personnels';

    protected $fillable = [
        'school_institution_id',
        'role_id',
        'nip',
        'name',
        'gender',
        'birth_place',
        'birth_date',
        'hire_date',
        'address',
        'phone_number',
        'email',
        'status',
        'avatar',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_personnels.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            $model->school_institution_id = session('lembaga')['id'] ?? 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload = [
            'nip'                   => $request->nip,
            'name'                  => $request->name,
            'gender'                => $request->gender,
            'birth_place'           => $request->birth_place,
            'birth_date'            => $request->birth_date,
            'hire_date'             => $request->hire_date,
            'address'               => $request->address,
            'phone_number'          => $request->phone_number,
            'email'                 => $request->email,
            'status'                => $request->status ?? 'active',
        ];
        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload = [
            'nip'           => $request->nip ?? $data->nip,
            'name'          => $request->name ?? $data->name,
            'gender'        => $request->gender ?? $data->gender,
            'birth_place'   => $request->birth_place ?? $data->birth_place,
            'birth_date'    => $request->birth_date ?? $data->birth_date,
            'hire_date'     => $request->hire_date ?? $data->hire_date,
            'address'       => $request->address ?? $data->address,
            'phone_number'  => $request->phone_number ?? $data->phone_number,
            'email'         => $request->email ?? $data->email,
            'status'        => $request->status ?? $data->status,
        ];
        return $payload;
    }

    /** URL foto profile (mengikuti MEDIA_DISK: lokal / Google Drive / S3). Foto kosong -> foto bawaan. */
    public function getAvatarUrlAttribute(): string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->avatar);
    }

    public function code(){
        return $this->belongsTo(Person::class, 'id', 'referenceable_id')->where('referenceable_type', 'App\Models\Edu\Personnel');
    }

    /** Akun login yang tertaut ke guru/staff ini (users.personnel_id). */
    public function account()
    {
        return $this->hasOne(User::class, 'personnel_id');
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function divisions()
    {
        return $this->hasMany(PersonnelRole::class, 'personnel_id');
    }

    public function subjects()
    {
        return $this->hasMany(PersonnelSubject::class, 'personnel_id');    
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
    
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}