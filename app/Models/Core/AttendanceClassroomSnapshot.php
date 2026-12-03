<?php

namespace App\Models\Core;

use App\Models\Std\StdClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Snapshot kelas siswa pada saat absensi. Baris bersifat immutable dan dipakai bersama
 * oleh banyak absensi yang datanya sama (snapshot_hash).
 */
class AttendanceClassroomSnapshot extends Model
{
    protected $table = 'core_attendance_classroom_snapshots';

    protected $fillable = [
        'class_id',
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
        return $this->hasMany(Attendance::class, 'attendance_classroom_snapshot_id');
    }

    /** Data kelas saat ini (bukan snapshot). Untuk data saat absen, pakai kolom snapshot ini. */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(StdClass::class, 'class_id')->withTrashed();
    }
}
