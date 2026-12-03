<?php

namespace App\Models\Core;

use App\Models\Sys\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Snapshot semester pada saat absensi. Baris bersifat immutable dan dipakai bersama
 * oleh banyak absensi yang datanya sama (snapshot_hash).
 */
class AttendanceSemesterSnapshot extends Model
{
    protected $table = 'core_attendance_semester_snapshots';

    protected $fillable = [
        'semester_id',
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
        return $this->hasMany(Attendance::class, 'attendance_semester_snapshot_id');
    }

    /** Data semester saat ini (bukan snapshot). Untuk data saat absen, pakai kolom snapshot ini. */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id')->withTrashed();
    }
}
