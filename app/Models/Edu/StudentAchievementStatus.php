<?php
namespace App\Models\Edu;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentAchievementStatus extends Model
{
    protected $table = 'edu_student_achievement_statuses';

    protected $fillable = [
        'school_institution_id',
        'student_achievement_id',
        'status',
        'system_note',
        'reviewer_note',
        'evidence_path',
        'created_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_achievement_statuses.school_institution_id', session('lembaga')['id']);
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

    public function rawPayloadInsert($request)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? lembaga()->id,
            'student_achievement_id' => $request->student_achievement_id,
            'status' => $request->status ?? 'dibuat',
            'system_note' => $request->system_note,
            'reviewer_note' => $request->reviewer_note,
            'evidence_path' => $request->evidence_path,
        ];
    }

    // Relations

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function studentAchievement()
    {
        return $this->belongsTo(StudentAchievement::class, 'student_achievement_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}