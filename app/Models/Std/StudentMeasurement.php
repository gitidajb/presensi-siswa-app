<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMeasurement extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_measurements';

    protected $fillable = [
        'student_id','height_cm','weight_kg','head_circumference_cm',
        'measurement_date','notes',
    ];

    protected $casts = [
        'height_cm' => 'decimal:2',
        'weight_kg' => 'decimal:2',
        'head_circumference_cm' => 'decimal:2',
        'measurement_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
