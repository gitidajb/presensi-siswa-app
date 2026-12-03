<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Models\Edu\SessionTime;
use App\Models\Core\Person;

class JournalAttendance extends Model
{
    use SoftDeletes;

    protected $table = 'edu_journal_attendances';

    protected $fillable = [
        'school_institution_id',
        'person_id',
        'journal_schedule_id',
        'session_time_id',
        'date',
        'subject',
        'topic',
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
            'person_id' => $request->person_id,
            'journal_schedule_id' => $request->journal_schedule_id,
            'session_time_id' => $request->session_time_id,
            'date' => $request->date,
            'subject' => $request->subject,
            'topic' => $request->topic,
            'note' => $request->note,
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'person_id' => $request->person_id ?? $data->person_id,
            'journal_schedule_id' => $request->journal_schedule_id ?? $data->journal_schedule_id,
            'session_time_id' => $request->session_time_id ?? $data->session_time_id,
            'date' => $request->date ?? $data->date,
            'subject' => $request->subject ?? $data->subject,
            'topic' => $request->topic ?? $data->topic,
            'note' => $request->note ?? $data->note,
        ];
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function journalSchedule()
    {
        return $this->belongsTo(JournalSchedule::class, 'journal_schedule_id');
    }

    public function sessionTime()
    {
        return $this->belongsTo(SessionTime::class, 'session_time_id');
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
