<?php

namespace App\Models\Edu;

use App\Models\Edu\StudentViolation;
use App\Models\Std\Student;
use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentCounselingMinute extends Model
{
    use SoftDeletes;

    protected $table = 'edu_student_counseling_minutes';

    protected $fillable = [
        'school_institution_id',
        'student_id',
        'student_violation_id',
        'document_number',
        'session_at',
        'pdf_template_code',
        'status',
        'problem_description',
        'counseling_result',
        'action_agreement',
        'snapshot',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_student_counseling_minutes.school_institution_id', session('lembaga')['id']);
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
        $payload['student_violation_id'] = $request->student_violation_id;
        $payload['document_number'] = $request->document_number;
        $payload['session_at'] = $request->session_at ? Carbon::parse($request->session_at)->format('Y-m-d H:i:s') : null;
        $payload['pdf_template_code'] = $request->pdf_template_code;
        $payload['status'] = $request->status;
        $payload['problem_description'] = $request->problem_description;
        $payload['counseling_result'] = $request->counseling_result;
        $payload['action_agreement'] = $request->action_agreement;

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['student_id'] = $request->has('student_id') ? $request->student_id : $data->student_id;
        $payload['student_violation_id'] = $request->has('student_violation_id') ? $request->student_violation_id : $data->student_violation_id;
        $payload['document_number'] = $request->has('document_number') ? $request->document_number : $data->document_number;
        $payload['session_at'] = $request->has('session_at') ? ($request->session_at ? Carbon::parse($request->session_at)->format('Y-m-d H:i:s') : null) : $data->session_at;
        $payload['pdf_template_code'] = $request->has('pdf_template_code') ? $request->pdf_template_code : $data->pdf_template_code;
        $payload['status'] = $request->has('status') ? $request->status : $data->status;
        $payload['problem_description'] = $request->has('problem_description') ? $request->problem_description : $data->problem_description;
        $payload['counseling_result'] = $request->has('counseling_result') ? $request->counseling_result : $data->counseling_result;
        $payload['action_agreement'] = $request->has('action_agreement') ? $request->action_agreement : $data->action_agreement;

        return $payload;
    }

    // Relations
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function violation()
    {
        return $this->belongsTo(StudentViolation::class, 'student_violation_id');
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
