<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use SoftDeletes;

    protected $table = 'std_schools';

    protected $fillable = [
        'name','address','hamlet','village','district','regency','province',
        'education_level','notes',
    ];

    public function studentEducations(): HasMany
    {
        return $this->hasMany(StudentEducation::class, 'school_id');
    }
}
