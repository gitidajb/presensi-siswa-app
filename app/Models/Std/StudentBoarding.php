<?php

namespace App\Models\Std;

use App\Models\Sys\Boarding;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentBoarding extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_boardings';

    public const STATUS_ACTIVE = 'Aktif';
    public const STATUS_EXITED = 'Keluar';

    protected $fillable = [
        'school_institution_id',
        'student_id',
        'boarding_id',
        'room',
        'entered_at',
        'exited_at',
        'status',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'entered_at' => 'date',
        'exited_at'  => 'date',
    ];

    protected static function booted()
    {
        // Filter per lembaga (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('std_student_boardings.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->id() ?? 1;
            $model->saveQuietly();
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('std_student_boardings.status', self::STATUS_ACTIVE);
    }

    // Relations
    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function boarding()
    {
        return $this->belongsTo(Boarding::class, 'boarding_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');
    }
}
