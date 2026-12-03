<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAssistance extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_assistances';

    protected $fillable = [
        'student_id','is_kps_recipient','kps_number','is_kip_recipient','kip_number',
        'kip_name','kks_number','is_pip_eligible','pip_eligibility_reason','notes',
    ];

    protected $casts = [
        'is_kps_recipient' => 'boolean',
        'is_kip_recipient' => 'boolean',
        'is_pip_eligible' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
