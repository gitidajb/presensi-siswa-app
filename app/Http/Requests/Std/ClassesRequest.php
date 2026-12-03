<?php

namespace App\Http\Requests\Std;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassesRequest extends FormRequest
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
     * Mengikuti tabel std_classes: unique(school_institution_id, code) dan
     * unique(school_institution_id, sort_order). Data yang sudah dihapus (soft delete) tetap
     * memakai kode/urutannya di database, jadi ikut dicek agar tidak error unique.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->input('school_institution_id') ?: lembaga()?->id;
        $ignoreId = $this->route('id');

        $unique = fn(string $column) => Rule::unique('std_classes', $column)
            ->where('school_institution_id', $schoolId)
            ->ignore($ignoreId);

        return [
            'code'         => ['required', 'string', 'max:255', $unique('code')],
            'name'         => ['required', 'string', 'max:100'],
            'sort_order'         => ['nullable', 'integer', 'min:1', $unique('sort_order')],
            'description'  => ['nullable', 'string'],
            'personnel_id' => [
                'nullable', 'integer',
                Rule::exists('edu_personnels', 'id')->whereNull('deleted_at')->where('school_institution_id', $schoolId),
            ],
            'is_active'    => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code'         => 'kode kelas',
            'name'         => 'nama kelas',
            'sort_order'         => 'urutan',
            'description'  => 'deskripsi',
            'personnel_id' => 'wali kelas',
            'is_active'    => 'status',
        ];
    }
}