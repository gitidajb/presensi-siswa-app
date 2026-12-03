<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentViolationRequest extends FormRequest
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
            'category_id' => ['required', Rule::exists('edu_violation_categories', 'id')->whereNull('deleted_at')],
            'academic_year_id' => ['nullable', Rule::exists('sys_academic_years', 'id')->whereNull('deleted_at')],
            'semester_id' => ['nullable', Rule::exists('sys_semesters', 'id')->whereNull('deleted_at')],
            'occurred_at' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
            'evidence' => [
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120',
                function ($attribute, $file, $fail) {
                // batasi dimensi foto agar proses resize tidak kehabisan memori
                $info = strtolower($file->getClientOriginalExtension()) === 'pdf' ? null : @getimagesize($file->getRealPath());
                if ($info && max($info[0], $info[1]) > 8000) {
                    $fail('Dimensi foto terlalu besar (maksimal 8000 piksel).');
                }
            },
            ],
            'reporter_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'evidence.uploaded' => 'Bukti gagal diunggah. Ukuran file mungkin melebihi batas server.',
            'evidence.mimes'    => 'Bukti harus berformat JPG, PNG, WEBP, atau PDF.',
            'evidence.max'      => 'Ukuran bukti maksimal 5MB.',
        ];
    }
}