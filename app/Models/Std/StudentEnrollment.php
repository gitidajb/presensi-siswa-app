<?php

namespace App\Models\Std;

use App\Models\Sys\AcademicYear;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_enrollments';

    protected $fillable = [
        'school_institution_id','student_id','class_id','academic_year_id','nipd',
        'study_group','is_current','status','source_sheet','source_row','enrolled_at',
        'ended_at','notes',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'source_row' => 'integer',
        'enrolled_at' => 'date',
        'ended_at' => 'date',
    ];

    public function schoolInstitution(): BelongsTo
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(StdClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
