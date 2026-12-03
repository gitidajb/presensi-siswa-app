<?php

namespace App\Models\Edu;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Timeline status surat peringatan (edu_student_sp_letter_statuses).
 * Satu baris = satu perubahan status; `note` berisi alasan (wajib bila status revoked / dicabut).
 */
class StudentSpLetterStatus extends Model
{
    protected $table = 'edu_student_sp_letter_statuses';

    protected $fillable = [
        'school_institution_id',
        'student_sp_letter_id',
        'status',
        'note',
        'created_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_sp_letter_statuses.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            // Tanpa user login (job terjadwal) dibiarkan NULL = "Sistem", tidak dipaksa ke user 1.
            $model->created_by ??= auth()->id();
        });
    }

    public function letter()
    {
        return $this->belongsTo(StudentSpLetter::class, 'student_sp_letter_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
