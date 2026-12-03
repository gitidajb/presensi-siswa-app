<?php

namespace App\Http\Requests\Sys;

use App\Models\Sys\Boarding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BoardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Kode asrama unik per lembaga. Data yang sudah dihapus (soft delete) tetap
     * memakai kodenya di database, jadi ikut dicek agar tidak error unique.
     */
    public function rules(): array
    {
        $schoolId = $this->input('school_institution_id') ?: lembaga()?->id;

        return [
            'code'            => [
                'required', 'string', 'max:50',
                Rule::unique('sys_boardings', 'code')
                    ->where('school_institution_id', $schoolId)
                    ->ignore($this->route('id')),
            ],
            'name'            => ['required', 'string', 'max:150'],
            'type'            => ['required', Rule::in(Boarding::TYPES)],
            'capacity'        => ['nullable', 'integer', 'min:1', 'max:100000'],
            'location'        => ['nullable', 'string', 'max:255'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'is_active'       => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code'            => 'kode asrama',
            'name'            => 'nama asrama',
            'type'            => 'jenis asrama',
            'capacity'        => 'kapasitas',
            'location'        => 'lokasi',
            'supervisor_name' => 'pembina asrama',
            'description'     => 'deskripsi',
            'is_active'       => 'status',
        ];
    }
}
