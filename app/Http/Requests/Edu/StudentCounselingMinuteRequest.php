<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentCounselingMinuteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', Rule::exists('std_students', 'id')->whereNull('deleted_at')],
            'student_violation_id' => ['nullable', Rule::exists('edu_student_violations', 'id')->whereNull('deleted_at')],
            'document_number' => ['required', 'string', 'max:100', Rule::unique('edu_student_counseling_minutes', 'document_number')->where('school_institution_id', lembaga()->id)->ignore($this->route('id'))->whereNull('deleted_at')],
            'session_at' => ['required', 'date'],
            'pdf_template_code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'escalated'])],
            'problem_description' => ['nullable', 'string'],
            'counseling_result' => ['nullable', 'string'],
            'action_agreement' => ['nullable', 'string'],
        ];
    }
}
