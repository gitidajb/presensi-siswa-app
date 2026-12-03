<?php

namespace App\Http\Requests\Sys;

use Illuminate\Foundation\Http\FormRequest;

class SchoolInstitutionRequest extends FormRequest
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
        // Jika route untuk menampilkan tampilan (display)
        if ($this->routeIs('school_institution.display')) {
            return [
                'logo'       => ['nullable', 'mimes:png,jpg,jpeg,gif'],
                'background' => ['nullable', 'max:2048'],
                'text_color' => ['nullable', 'max:2048'],
            ];
        }

        // Jika route untuk update data lembaga
        if ($this->routeIs('school_institution.update')) {
            return [
                'name'             => ['required', 'string', 'max:255'],
                'slogan'           => ['nullable', 'string', 'max:255'],
                'school_level_id'  => ['required', 'exists:sys_school_levels,id'],
                'principal_name'   => ['nullable', 'string', 'max:255'],
                'phone_number'     => ['nullable', 'string', 'max:20'],
                'email'            => ['nullable', 'email', 'max:255'],
                'status'           => ['required', 'in:Active,Inactive'],
            ];
        }

        // Default (untuk create misalnya)
        return [
            'name'             => ['required', 'string', 'max:255'],
            'slogan'           => ['nullable', 'string', 'max:255'],
            'school_level_id'  => ['required', 'exists:sys_school_levels,id'],
            'principal_name'   => ['nullable', 'string', 'max:255'],
            'phone_number'     => ['nullable', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:255'],
            'status'           => ['required', 'in:Active,Inactive'],
        ];
    }
}
