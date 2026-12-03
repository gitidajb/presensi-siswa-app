<?php

namespace App\Http\Requests\Core;

use App\Models\Core\AttendanceAutomatic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceAutomaticRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:150'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'start_date'    => ['nullable', 'date'],
            'end_date'      => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'        => ['required', Rule::in(AttendanceAutomatic::STATUSES)],
            'active_days'   => ['required', 'array', 'min:1'],
            'active_days.*' => ['string', Rule::in(AttendanceAutomatic::DAYS)],
            'is_active'     => ['nullable', 'boolean'],
            'student_ids'   => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:std_students,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'          => 'nama',
            'description'   => 'deskripsi',
            'start_date'    => 'tanggal mulai',
            'end_date'      => 'tanggal selesai',
            'status'        => 'status presensi',
            'active_days'   => 'hari aktif',
            'active_days.*' => 'hari aktif',
            'is_active'     => 'status',
            'student_ids'   => 'siswa',
        ];
    }

    public function messages(): array
    {
        return [
            'active_days.required' => 'Pilih minimal satu hari aktif.',
            'active_days.min'      => 'Pilih minimal satu hari aktif.',
        ];
    }
}