<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentParent extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_parents';

    protected $fillable = [
        'student_id','relationship','name','nik','birth_date','birth_year',
        'education','occupation','income','address','status','notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'birth_year' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
