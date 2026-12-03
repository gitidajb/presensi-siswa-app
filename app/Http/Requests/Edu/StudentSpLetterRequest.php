<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentSpLetterRequest extends FormRequest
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
            'sp_rule_id' => ['required', Rule::exists('edu_sp_rules', 'id')->whereNull('deleted_at')],
            'academic_year_id' => ['nullable', Rule::exists('sys_academic_years', 'id')->whereNull('deleted_at')],
            'semester_id' => ['nullable', Rule::exists('sys_semesters', 'id')->whereNull('deleted_at')],
            // letter_number tidak diinput: dibuat otomatis saat surat diterbitkan
            'issued_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'acknowledged', 'revoked'])],
            // alasan perubahan status; wajib saat status menjadi revoked (dicabut) -> dicek di StudentSpLetterServices
            'status_note' => ['nullable', 'string', 'max:500'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'reason_description' => ['nullable', 'string'],
        ];
    }
}