<?php

namespace App\Models\Core;

use App\Models\Sys\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Snapshot tahun ajaran pada saat absensi. Baris bersifat immutable dan dipakai bersama
 * oleh banyak absensi yang datanya sama (snapshot_hash).
 */
class AttendanceAcademicYearSnapshot extends Model
{
    protected $table = 'core_attendance_academic_year_snapshots';

    protected $fillable = [
        'academic_year_id',
        'code',
        'name',
        'snapshot_hash',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->created_by ??= auth()->id();
        });
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'attendance_academic_year_snapshot_id');
    }

    /** Data tahun ajaran saat ini (bukan snapshot). Untuk data saat absen, pakai kolom snapshot ini. */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id')->withTrashed();
    }
}
