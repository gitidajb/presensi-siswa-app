<?php

namespace App\Models\Edu;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Models\Edu\Subject;
use App\Models\Edu\SessionTime;
use App\Models\Core\Person;
use App\Models\Std\StdClass;
use Illuminate\Database\Eloquent\Builder;


class JournalSchedule extends Model
{
    use SoftDeletes;

    protected $table = 'edu_journal_schedules';

    protected $fillable = [
        'school_institution_id',
        'subject_id',
        'class_id',
        'personnel_id',
        'start_session_time_id',
        'end_session_time_id',
        'day_of_week',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_journal_schedules.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            $model->school_institution_id = session('lembaga')['id'] ?? 1;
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
            'subject_id' => $request->subject_id,
            'class_id' => $request->class_id,
            'personnel_id' => $request->personnel_id,
            'start_session_time_id' => $request->start_session_time_id,
            'end_session_time_id' => $request->end_session_time_id,
            'day_of_week' => $request->day_of_week,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'subject_id' => $request->subject_id ?? $data->subject_id,
            'class_id' => $request->class_id ?? $data->class_id,
            'personnel_id' => $request->personnel_id ?? $data->personnel_id,
            'start_session_time_id' => $request->start_session_time_id ?? $data->start_session_time_id,
            'end_session_time_id' => $request->end_session_time_id ?? $data->end_session_time_id,
            'day_of_week' => $request->day_of_week ?? $data->day_of_week,
            'description' => $request->description ?? $data->description,
            'is_active' => $request->is_active ?? $data->is_active,
        ];
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function startSessionTime()
    {
        return $this->belongsTo(SessionTime::class, 'start_session_time_id');
    }

    public function endSessionTime()
    {
        return $this->belongsTo(SessionTime::class, 'end_session_time_id');
    }

    public function stdClass()
    {
        return $this->belongsTo(StdClass::class, 'class_id');
    }

    public function personnel()
    {
        return $this->belongsTo(Personnel::class, 'personnel_id');
    }

    public function journalAttendances()
    {
        return $this->hasMany(JournalAttendance::class, 'journal_schedule_id');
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