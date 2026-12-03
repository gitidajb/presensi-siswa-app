<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentIdentifier extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_identifiers';

    protected $fillable = [
        'student_id','identifier_type','identifier_value','notes',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
