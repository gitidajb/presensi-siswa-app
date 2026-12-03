<?php

namespace App\Models\Std;

use App\Models\Edu\Personnel;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\SchoolInstitution;
use App\Models\Sys\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;


class StudentClassroom extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_classrooms';

    protected $fillable = [
        'class_id',
        'school_institution_id',
        'academic_year_id',
        'semester_id',
        'student_id',
        'created_by',
        'updated_by',
        'deleted_by',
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
            $model->saveQuietly();
        });
    }

    // Relations
    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    // relation academic_year
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function class()
    {
        return $this->belongsTo(StdClass::class, 'class_id');
    }

    // relation semester
    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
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
