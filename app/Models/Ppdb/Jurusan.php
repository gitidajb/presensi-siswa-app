<?php

namespace App\Models\Ppdb;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jurusan extends Model
{
    use SoftDeletes;

    protected $table = 'sys_majors';

    protected $fillable = [
        'school_institution_id',
        'name',
        'code',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('sys_majors.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->id() ?? 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? lembaga()->id;
        $payload['name'] = $request->name;
        $payload['code'] = $request->code; // sudah di-uppercase di JurusanRequest
        $payload['description'] = $request->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['name'] = $request->has('name') ? $request->name : $data->name;
        $payload['code'] = $request->has('code') ? $request->code : $data->code;
        $payload['description'] = $request->has('description') ? $request->description : $data->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    // Jurusan yang dibuka untuk pendaftaran (dipakai pilihan jurusan di form PPDB)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('sys_majors.is_active', true);
    }

    // Relations
    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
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
}
