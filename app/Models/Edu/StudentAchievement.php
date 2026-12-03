<?php

namespace App\Models\Edu;

use App\Models\Std\Student;
use App\Models\Std\StudentClassroom;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\SchoolInstitution;
use App\Models\Sys\Semester;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentAchievement extends Model
{
    use SoftDeletes;

    protected $table = 'edu_student_achievements';

    protected $fillable = [
        'school_institution_id',
        'student_id',
        'classroom_id',
        'category_id',
        'academic_year_id',
        'semester_id',
        'occurred_at',
        'description',
        'evidence_path',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /** URL bukti (mengikuti MEDIA_DISK: lokal / Google Drive / S3). Kosong -> null. */
    public function getEvidenceUrlAttribute(): ?string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->evidence_path, null);
    }

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_achievements.school_institution_id', session('lembaga')['id']);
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
        });
    }

    // label, warna teks, warna latar
    public const STATUS_STYLES = [
        'all'      => ['Semua',    '#64748b', 'rgba(100,116,139,.15)'],
        'dibuat'   => ['Dibuat',   '#64748b', 'rgba(100,116,139,.15)'],
        'ditinjau' => ['Ditinjau', '#2563eb', 'rgba(37,99,235,.15)'],
        'approve'  => ['Approve',  '#16a34a', 'rgba(22,163,74,.15)'],
        'reject'   => ['Reject',   '#dc2626', 'rgba(220,38,38,.15)'],
        'selesai'  => ['Selesai',  '#0d9488', 'rgba(13,148,136,.15)'],
    ];

    // Alur status: dibuat -> ditinjau -> (reject | approve -> selesai)
    public const TRANSITIONS = [
        'dibuat'   => ['ditinjau'],
        'ditinjau' => ['reject', 'approve'],
        'approve'  => ['selesai'],
    ];

    public const ACTION_LABELS = [
        'ditinjau' => 'Tinjau',
        'approve'  => 'Approve',
        'reject'   => 'Reject',
        'selesai'  => 'Selesai',
    ];

    // Edit hanya saat 'dibuat'; hapus hanya saat 'dibuat' / 'ditinjau'
    public static function canEdit($status)
    {
        return $status === 'dibuat';
    }

    public static function canDelete($status)
    {
        return in_array($status, ['dibuat', 'ditinjau'], true);
    }

    public static function actionsFor($status)
    {
        return collect(self::TRANSITIONS[$status] ?? [])->map(fn($to) => [
            'status' => $to,
            'label'  => self::ACTION_LABELS[$to],
            'color'  => self::statusColor($to),
        ])->values();
    }

    public static function statusCounts()
    {
        return static::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all();
    }

    public static function statusLabel($status)
    {
        return (self::STATUS_STYLES[$status] ?? [ucfirst((string) $status)])[0];
    }

    public static function statusColor($status)
    {
        return (self::STATUS_STYLES[$status] ?? [null, '#64748b'])[1];
    }

    public static function statusBadge($status)
    {
        [$label, $color, $bg] = self::STATUS_STYLES[$status] ?? [ucfirst((string) $status), '#64748b', 'rgba(100,116,139,.15)'];

        return '<span style="display:inline-flex;align-items:center;gap:6px;padding:2px 10px;border-radius:9999px;'
            . 'font-size:12px;font-weight:600;line-height:18px;white-space:nowrap;color:' . $color . ';background:' . $bg . '">'
            . '<span style="width:6px;height:6px;border-radius:9999px;background:' . $color . '"></span>'
            . e($label) . '</span>';
    }

    public function rawPayloadInsert($request)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? lembaga()->id,
            'student_id'            => $request->student_id,
            'classroom_id'          => $request->classroom_id,
            'category_id'           => $request->category_id,
            'academic_year_id'      => $request->academic_year_id,
            'semester_id'           => $request->semester_id,
            'occurred_at'           => $request->occurred_at ? Carbon::parse($request->occurred_at)->format('Y-m-d H:i:s') : null,
            'description'           => $request->description,
            'status'                => 'dibuat', // prestasi baru selalu berstatus dibuat
        ];
    }

    // Status TIDAK diubah lewat update; perubahan status hanya lewat changeStatus()
    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'student_id'            => $request->has('student_id') ? $request->student_id : $data->student_id,
            'classroom_id'          => $request->has('classroom_id') ? $request->classroom_id : $data->classroom_id,
            'category_id'           => $request->has('category_id') ? $request->category_id : $data->category_id,
            'academic_year_id'      => $request->has('academic_year_id') ? $request->academic_year_id : $data->academic_year_id,
            'semester_id'           => $request->has('semester_id') ? $request->semester_id : $data->semester_id,
            'occurred_at'           => $request->has('occurred_at') ? ($request->occurred_at ? Carbon::parse($request->occurred_at)->format('Y-m-d H:i:s') : null) : $data->occurred_at,
            'description'           => $request->has('description') ? $request->description : $data->description,
        ];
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
    public function classroom()  
    {
        return $this->belongsTo(StudentClassroom::class, 'classroom_id');    
    }

    public function category()
    {
        return $this->belongsTo(AchievementCategory::class, 'category_id');
    }

    // point relasi edu_student_point_transactions source_type=student_achievement	source_id
    public function point()
    {
        return $this->hasOne(StudentPointTransaction::class, 'source_id', 'id')->where('source_type', 'student_achievement');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function statuses()
    {
        return $this->hasMany(StudentAchievementStatus::class, 'student_achievement_id')
            ->orderBy('created_at', 'desc');
    }

    public function latestStatus()
    {
        return $this->hasOne(StudentAchievementStatus::class, 'student_achievement_id')
            ->latestOfMany();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}