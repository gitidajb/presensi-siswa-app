<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTransportation extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_transportations';

    protected $fillable = [
        'student_id','living_arrangement','transportation',
        'distance_to_school_km','travel_time','notes',
    ];

    protected $casts = [
        'distance_to_school_km' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
