<?php

namespace App\Http\Requests\Core;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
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
        if ($this->id) {
            $roles['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('core_roles', 'code')
                    ->where('school_institution_id', $this->school_institution_id)
                    ->ignore($this->id),
            ];
        } else {
            $roles['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('core_roles', 'code')
                    ->where('school_institution_id', $this->school_institution_id),
            ];
        }
        $roles['name'] = 'required|string|max:100';
        $roles['description'] = 'nullable|string|max:500';
        $roles['schedules_types'] = 'nullable|array';
        $roles['schedules_types.*'] = 'integer|exists:core_schedule_types,id';
        $roles['is_active'] = 'boolean';
        return $roles;
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode divisi harus diisi',
            'code.unique' => 'Kode divisi sudah terdaftar',
            'code.max' => 'Kode divisi maksimal 50 karakter',
            'name.required' => 'Nama divisi harus diisi',
            'name.max' => 'Nama divisi maksimal 100 karakter',
            'description.max' => 'Deskripsi maksimal 500 karakter'
        ];
    }
}
