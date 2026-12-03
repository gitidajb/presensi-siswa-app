<?php

namespace App\Models\Edu;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Models\Edu\SessionTime;
use App\Models\Edu\JournalSchedule;

class JournalAttendance extends Model
{
    use SoftDeletes;

    protected $table = 'edu_journal_attendances';

    protected $fillable = [
        'school_institution_id',
        'personnel_id',
        'journal_schedule_id',
        'date',
        'subject',
        'topic',
        'note',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_journal_attendances.school_institution_id', session('lembaga')['id']);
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
            'school_institution_id' => session('lembaga')['id'] ?? 1,
            'personnel_id' => $request->personnel_id,
            'journal_schedule_id' => $request->journal_schedule_id,
            'date' => $request->date,
            'subject' => $request->subject,
            'topic' => $request->topic,
            'note' => $request->note,
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $data->school_institution_id,
            'personnel_id' => $request->personnel_id ?? $data->personnel_id,
            'journal_schedule_id' => $request->journal_schedule_id ?? $data->journal_schedule_id,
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

    public function personel()
    {
        return $this->belongsTo(Personnel::class, 'personnel_id');
    }

    public function journalSchedule()
    {
        return $this->belongsTo(JournalSchedule::class, 'journal_schedule_id');
    }

    public function studentAttendances()
    {
        return $this->hasMany(JurnalStudentAttendance::class, 'journal_attendance_id');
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
