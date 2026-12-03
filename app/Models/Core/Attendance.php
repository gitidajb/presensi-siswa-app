<?php

namespace App\Models\Core;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = 'core_attendances';

    protected $fillable = [
        'school_institution_id',
        'attendance_student_snapshot_id',
        'attendance_classroom_snapshot_id',
        'attendance_semester_snapshot_id',
        'attendance_academic_year_snapshot_id',
        'attendance_schedule_snapshot_id',
        'person_id',
        'schedule_id',
        'special_schedule_slot_id',
        'date',
        'check_in',
        'check_out',
        'status',
        'status_in',
        'status_out',
        'method',
        'late_duration',
        'early_leave_duration',
        'note',
        'documents',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload = [
            'school_institution_id' => $request->school_institution_id,
            'person_id' => $request->person_id,
            'schedule_id' => $request->schedule_id,
            'date' => $request->date,
            'check_in' => $request->check_in,
            'check_out' => $request->check_out,
            'status' => $request->status,
            'method' => $request->method,
            'late_duration' => $request->late_duration,
            'early_leave_duration' => $request->early_leave_duration,
            'note' => $request->note,
            'documents' => $request->documents,
        ];
        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload = [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'person_id' => $request->person_id ?? $data->person_id,
            'schedule_id' => $request->schedule_id ?? $data->schedule_id,
            'date' => $request->date ?? $data->date,
            'check_in' => $request->check_in ?? $data->check_in,
            'check_out' => $request->check_out ?? $data->check_out,
            'status' => $request->status ?? $data->status,
            'method' => $request->method ?? $data->method,
            'late_duration' => $request->late_duration ?? $data->late_duration,
            'early_leave_duration' => $request->early_leave_duration ?? $data->early_leave_duration,
            'note' => $request->note ?? $data->note,
            'documents' => $request->documents ?? $data->documents,
        ];
        return $payload;
    }

    public function studentSnapshot()
    {
        return $this->belongsTo(AttendanceStudentSnapshot::class, 'attendance_student_snapshot_id');
    }

    public function classroomSnapshot()
    {
        return $this->belongsTo(AttendanceClassroomSnapshot::class, 'attendance_classroom_snapshot_id');
    }

    public function semesterSnapshot()
    {
        return $this->belongsTo(AttendanceSemesterSnapshot::class, 'attendance_semester_snapshot_id');
    }

    public function academicYearSnapshot()
    {
        return $this->belongsTo(AttendanceAcademicYearSnapshot::class, 'attendance_academic_year_snapshot_id');
    }

    public function scheduleSnapshot()
    {
        return $this->belongsTo(AttendanceScheduleSnapshot::class, 'attendance_schedule_snapshot_id');
    }

    /** Transaksi poin dari absensi ini (check_in / check_out). */
    public function pointTransactions()
    {
        return $this->hasMany(\App\Models\Edu\StudentPointTransaction::class, 'source_id')
            ->where('source_type', self::class);
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function schedule()
    {
        return $this->belongsTo(AttendanceSchedule::class, 'schedule_id');
    }

    /** Slot jadwal khusus (ujian) yang dipakai absensi ini; null = jadwal reguler. */
    public function specialSlot()
    {
        return $this->belongsTo(SpecialScheduleSlot::class, 'special_schedule_slot_id')->withTrashed();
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