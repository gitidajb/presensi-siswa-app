<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentBankAccount extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_bank_accounts';

    protected $fillable = [
        'student_id','bank_name','account_number','account_holder','is_primary','notes',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
