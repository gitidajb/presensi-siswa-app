<?php

namespace App\Http\Requests\Sys;

use Illuminate\Foundation\Http\FormRequest;

class AcademicCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                 => ['required', 'string', 'max:150'],
            'start_date'           => ['required', 'date'],
            'end_date'             => ['required', 'date', 'after_or_equal:start_date'],
            'description'          => ['nullable', 'string', 'max:1000'],
            'is_attendance_exempt' => ['nullable', 'boolean'],
            'class_ids'            => ['nullable', 'array'],
            'class_ids.*'          => ['integer', 'exists:std_classes,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'       => 'nama kegiatan',
            'start_date' => 'tanggal mulai',
            'end_date'   => 'tanggal selesai',
            'class_ids'  => 'kelas',
        ];
    }
}
