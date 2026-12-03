<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEducation extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_educations';

    protected $fillable = [
        'student_id','school_id','school_name','school_address','education_level',
        'graduation_year','skhun_number','notes',
    ];

    protected $casts = [
        'graduation_year' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
