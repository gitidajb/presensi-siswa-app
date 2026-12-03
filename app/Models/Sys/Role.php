<?php

namespace App\Models\Sys;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Role extends Model
{
    use SoftDeletes;

    protected $table = 'sys_roles';

    protected $fillable = [
        'school_institution_id',
        'name',
        'is_main',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('school_institution_id', session('lembaga')['id']);
            }
        });
    }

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

        // RBAC: cerminkan ke tabel role spatie
        static::saved(function ($model) {
            if (Rbac::ready()) {
                Rbac::syncRole($model);
            }
        });
        static::deleted(function ($model) {
            if (Rbac::ready()) {
                Rbac::deleteRole($model);
            }
        });
    }

    public function rawPayloadInsert($request)
    {
            $payload['school_institution_id'] = $request->school_institution_id;
            $payload['name']                  = $request->name;
            return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
            $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
            $payload['name']                  = $request->name ?? $data->name;
            return $payload;
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id', 'id');
    }
}
