<?php

namespace App\Models\Core;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;


class RoleSchedulesType extends Model
{
    use SoftDeletes;

    protected $table = 'core_role_schedule_types';

    protected $fillable = [
        'school_institution_id',
        'role_id',
        'schedule_type_id',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('core_role_schedule_types.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            $model->school_institution_id = session('lembaga')['id'] ?? null;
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
            'school_institution_id' => $request->school_institution_id,
            'role_id' => $request->role_id,
            'schedule_type_id' => $request->schedule_type_id,
            'is_active' => $request->is_active ?? true,
        ];
        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload = [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'role_id' => $request->role_id ?? $data->role_id,
            'schedule_type_id' => $request->schedule_type_id ?? $data->schedule_type_id,
            'is_active' => $request->is_active ?? $data->is_active,
        ];
        return $payload;
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function scheduleType()
    {
        return $this->belongsTo(ScheduleType::class, 'schedule_type_id');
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