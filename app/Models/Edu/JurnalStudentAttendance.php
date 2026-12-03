<?php

namespace App\Models\Edu;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Models\Std\Student;

class JurnalStudentAttendance extends Model
{
    use SoftDeletes;

    protected $table = 'edu_journal_student_attendances';

    protected $fillable = [
        'school_institution_id',
        'journal_attendance_id',
        'student_id',
        'status',
        'note',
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
        return [
            'school_institution_id' => $request->school_institution_id,
            'journal_attendance_id' => $request->journal_attendance_id,
            'student_id' => $request->student_id,
            'status' => $request->status,
            'note' => $request->note,
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'journal_attendance_id' => $request->journal_attendance_id ?? $data->journal_attendance_id,
            'student_id' => $request->student_id ?? $data->student_id,
            'status' => $request->status ?? $data->status,
            'note' => $request->note ?? $data->note,
        ];
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function journalAttendance()
    {
        return $this->belongsTo(JournalAttendance::class, 'journal_attendance_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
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