<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentViolationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', Rule::in(['ditinjau', 'approve', 'reject', 'dibina', 'selesai'])],
            // Catatan wajib saat reject dan dibina
            'reporter_note' => [Rule::requiredIf(in_array($this->status, ['reject', 'dibina'])), 'nullable', 'string', 'max:1000'],
            'evidence'      => [
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120',
                function ($attribute, $file, $fail) {
                // batasi dimensi foto agar proses resize tidak kehabisan memori
                $info = strtolower($file->getClientOriginalExtension()) === 'pdf' ? null : @getimagesize($file->getRealPath());
                if ($info && max($info[0], $info[1]) > 8000) {
                    $fail('Dimensi foto terlalu besar (maksimal 8000 piksel).');
                }
            },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reporter_note.required' => 'Catatan wajib diisi.',
            'evidence.uploaded'      => 'Bukti gagal diunggah. Ukuran file mungkin melebihi batas server.',
            'evidence.mimes'         => 'Bukti harus berformat JPG, PNG, WEBP, atau PDF.',
            'evidence.max'           => 'Ukuran bukti maksimal 5MB.',
        ];
    }
}