<?php

namespace App\Models\Std;

use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistration extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_registrations';

    protected $fillable = [
        'school_institution_id','student_id','registration_number',
        'registration_date','committee','major_choice_1','major_choice_2','notes',
    ];

    protected $casts = [
        'registration_date' => 'date',
    ];

    public function schoolInstitution(): BelongsTo
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
