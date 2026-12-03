<?php

namespace App\Models\Core;

use App\Models\Std\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Snapshot siswa pada saat absensi. Baris bersifat immutable dan dipakai bersama
 * oleh banyak absensi yang datanya sama (snapshot_hash).
 */
class AttendanceStudentSnapshot extends Model
{
    protected $table = 'core_attendance_student_snapshots';

    protected $fillable = [
        'student_id',
        'code',
        'name',
        'nisn',
        'nipd',
        'gender',
        'avatar',
        'status',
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
        return $this->hasMany(Attendance::class, 'attendance_student_snapshot_id');
    }

    /** Data siswa saat ini (bukan snapshot). Untuk data saat absen, pakai kolom snapshot ini. */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withTrashed();
    }
}
