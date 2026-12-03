<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentAchievementStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', Rule::in(['ditinjau', 'approve', 'reject', 'selesai'])],
            // Catatan peninjau wajib saat reject
            'reviewer_note' => [Rule::requiredIf($this->status === 'reject'), 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reviewer_note.required' => 'Catatan wajib diisi.',
        ];
    }
}
