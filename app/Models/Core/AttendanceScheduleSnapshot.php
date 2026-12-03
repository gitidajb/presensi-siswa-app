<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Snapshot jadwal absensi pada saat absensi. Baris bersifat immutable dan dipakai bersama
 * oleh banyak absensi yang datanya sama (snapshot_hash).
 */
class AttendanceScheduleSnapshot extends Model
{
    protected $table = 'core_attendance_schedule_snapshots';

    protected $fillable = [
        'schedule_id',
        'schedule_type_id',
        'day_of_week',
        'start_time',
        'end_time',
        'tolerance_time',
        'min_check_in',
        'max_check_in',
        'min_check_out',
        'max_check_out',
        'is_active',
        'snapshot_hash',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->created_by ??= auth()->id();
        });
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'attendance_schedule_snapshot_id');
    }

    /** Jadwal absensi saat ini (bukan snapshot). Untuk data saat absen, pakai kolom snapshot ini. */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AttendanceSchedule::class, 'schedule_id')->withTrashed();
    }
}
