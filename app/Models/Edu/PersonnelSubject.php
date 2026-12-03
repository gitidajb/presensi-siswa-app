<?php

namespace App\Models\Edu;

use App\Models\Core\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;


class PersonnelSubject extends Model
{
    use SoftDeletes;

    protected $table = 'edu_personnel_subjects';

    protected $fillable = [
        'school_institution_id',
        'personnel_id',
        'subject_id',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_personnel_subjects.school_institution_id', session('lembaga')['id']);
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
        return [
            'school_institution_id' => $request->school_institution_id,
            'personnel_id' => $request->personnel_id,
            'subject_id' => $request->subject_id,
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'personnel_id' => $request->personnel_id ?? $data->personnel_id,
            'subject_id' => $request->subject_id ?? $data->subject_id,
        ];
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function personnel()
    {
        return $this->belongsTo(Personnel::class, 'personnel_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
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