<?php

namespace App\Models\Edu;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpRule extends Model
{
    use SoftDeletes;

    protected $table = 'edu_sp_rules';

    protected $fillable = [
        'school_institution_id',
        'code',
        'name',
        'sp_level',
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
                $builder->where('edu_sp_rules.school_institution_id', session('lembaga')['id']);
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
        $payload['code'] = $request->code;
        $payload['name'] = $request->name;
        $payload['sp_level'] = $request->sp_level;
        $payload['point'] = $request->point;
        $payload['description'] = $request->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['code'] = $request->has('code') ? $request->code : $data->code;
        $payload['name'] = $request->has('name') ? $request->name : $data->name;
        $payload['sp_level'] = $request->has('sp_level') ? $request->sp_level : $data->sp_level;
        $payload['point'] = $request->has('point') ? $request->point : $data->point;
        $payload['description'] = $request->has('description') ? $request->description : $data->description;
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    // Relations
    public function letters()
    {
        return $this->hasMany(StudentSpLetter::class, 'sp_rule_id');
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
