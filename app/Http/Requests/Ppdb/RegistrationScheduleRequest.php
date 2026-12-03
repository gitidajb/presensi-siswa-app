<?php

namespace App\Http\Requests\Ppdb;

use App\Models\Ppdb\RegistrationSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'quota'       => ['required', 'integer', 'min:0'],
            'status'      => ['required', Rule::in(array_keys(RegistrationSchedule::STATUSES))],
            'description' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'        => 'nama jadwal',
            'start_date'  => 'tanggal mulai',
            'end_date'    => 'tanggal selesai',
            'quota'       => 'kuota',
            'status'      => 'status',
            'description' => 'deskripsi',
        ];
    }
}
