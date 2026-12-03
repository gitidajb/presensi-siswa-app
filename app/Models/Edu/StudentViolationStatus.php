<?php

namespace App\Models\Edu;

use App\Models\Edu\StudentViolation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentViolationStatus extends Model
{

    protected $table = 'edu_student_violation_statuses';

    protected $fillable = [
        'school_institution_id',
        'student_violation_id',
        'status',
        'system_note',
        'reporter_note',
        'evidence_path',
        'created_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_violation_statuses.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
    }

    /** URL bukti (mengikuti MEDIA_DISK: lokal / Google Drive / S3). Kosong -> null. */
    public function getEvidenceUrlAttribute(): ?string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->evidence_path, null);
    }

    public function violation()
    {
        return $this->belongsTo(StudentViolation::class, 'student_violation_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}