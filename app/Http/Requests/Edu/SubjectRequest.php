<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;

class SubjectRequest extends FormRequest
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
            'code' => 'required|string|max:50|unique:edu_subjects,code,' . ($this->id ?? 'NULL'),
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean'
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode mata pelajaran harus diisi',
            'code.unique' => 'Kode mata pelajaran sudah terdaftar',
            'code.max' => 'Kode mata pelajaran maksimal 50 karakter',
            'name.required' => 'Nama mata pelajaran harus diisi',
            'name.max' => 'Nama mata pelajaran maksimal 100 karakter',
            'description.max' => 'Deskripsi maksimal 500 karakter'
        ];
    }
}
