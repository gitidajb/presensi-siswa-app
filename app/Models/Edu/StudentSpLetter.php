<?php

namespace App\Models\Edu;

use App\Models\Edu\SpRule;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\SchoolInstitution;
use App\Models\Sys\Semester;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentSpLetter extends Model
{
    use SoftDeletes;

    protected $table = 'edu_student_sp_letters';

    protected $fillable = [
        'school_institution_id',
        'student_id',
        'sp_rule_id',
        'academic_year_id',
        'semester_id',
        'letter_number',
        'summons_number',
        'summons_issued_at',
        'issued_at',
        'status',
        'document_path',
        'reason_description',
        'snapshot',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'summons_issued_at' => 'datetime',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_sp_letters.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->id() ?? 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? lembaga()->id;
        $payload['student_id'] = $request->student_id;
        $payload['sp_rule_id'] = $request->sp_rule_id;
        $payload['academic_year_id'] = $request->academic_year_id;
        $payload['semester_id'] = $request->semester_id;
        // Nomor surat dibuat otomatis saat diterbitkan; snapshot disusun oleh StudentSpLetterServices.
        $payload['letter_number'] = null;
        $payload['issued_at'] = $request->issued_at ?: now()->toDateString();
        $payload['status'] = $request->status ?: 'draft';
        $payload['reason_description'] = $request->reason_description;
        $payload['snapshot'] = null;
        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['student_id'] = $request->has('student_id') ? $request->student_id : $data->student_id;
        $payload['sp_rule_id'] = $request->has('sp_rule_id') ? $request->sp_rule_id : $data->sp_rule_id;
        $payload['academic_year_id'] = $request->has('academic_year_id') ? $request->academic_year_id : $data->academic_year_id;
        $payload['semester_id'] = $request->has('semester_id') ? $request->semester_id : $data->semester_id;
        $payload['letter_number'] = $data->letter_number;   // tidak bisa diubah manual
        $payload['issued_at'] = $request->has('issued_at') ? $request->issued_at : $data->issued_at;
        $payload['status'] = $request->has('status') ? $request->status : $data->status;
        $payload['reason_description'] = $request->has('reason_description') ? $request->reason_description : $data->reason_description;
        $payload['snapshot'] = $data->snapshot;

        return $payload;
    }

    // Relations
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function spRule()
    {
        return $this->belongsTo(SpRule::class, 'sp_rule_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /** Timeline status (terlama -> terbaru). */
    public function statuses()
    {
        return $this->hasMany(StudentSpLetterStatus::class, 'student_sp_letter_id')->orderBy('id');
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