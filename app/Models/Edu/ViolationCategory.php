<?php

namespace App\Models\Edu;

use App\Models\Edu\ViolationSeverity;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ViolationCategory extends Model
{
    use SoftDeletes;

    protected $table = 'edu_violation_categories';

    protected $fillable = [
        'school_institution_id',
        'violation_severity_id',
        'code',
        'name',
        'point',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_violation_categories.school_institution_id', session('lembaga')['id']);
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
        $payload['violation_severity_id'] = $request->violation_severity_id;
        $payload['code'] = $request->code;
        $payload['name'] = $request->name;
        $payload['point'] = $request->point;
        $payload['description'] = $request->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['violation_severity_id'] = $request->has('violation_severity_id') ? $request->violation_severity_id : $data->violation_severity_id;
        $payload['code'] = $request->has('code') ? $request->code : $data->code;
        $payload['name'] = $request->has('name') ? $request->name : $data->name;
        $payload['point'] = $request->has('point') ? $request->point : $data->point;
        $payload['description'] = $request->has('description') ? $request->description : $data->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    // Relations
    public function violationSeverity()
    {
        return $this->belongsTo(ViolationSeverity::class, 'violation_severity_id');
    }

    public function violations()
    {
        return $this->hasMany(StudentViolation::class, 'category_id');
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
