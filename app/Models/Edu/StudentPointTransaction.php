<?php

namespace App\Models\Edu;

use App\Models\Std\Student;
use App\Models\Std\StudentClassroom;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentPointTransaction extends Model
{
    use SoftDeletes;

    protected $table = 'edu_student_point_transactions';

    protected $fillable = [
        'school_institution_id',
        'academic_year_id',
        'semester_id',
        'student_id',
        'classroom_id',
        'source_type',
        'source_id',
        'source_key',
        'title',
        'description',
        'points_delta',
        'occurred_at',
        'created_by',
        'updated_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_point_transactions.school_institution_id', session('lembaga')['id']);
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
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    

    /** Riwayat kelas siswa (std_student_classrooms) saat transaksi poin dicatat. */
    public function classroom()
    {
        return $this->belongsTo(StudentClassroom::class, 'classroom_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * Relasi polymorphic ke sumber transaksi poin.
     */
    public function source(): MorphTo
    {
        return $this->morphTo('source','source_type','source_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}