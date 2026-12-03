<?php

namespace App\Http\Requests\Sys;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SemesterRequest extends FormRequest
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
        if (request()->routeIs('sys.semester.update')) {
            return [
                'code'   => ['required', 'max:50', Rule::unique('sys_semesters', 'code')->ignore($this->route('id'))->whereNull('deleted_at')],
                'name'   => ['required', 'max:50'],
                'status' => ['nullable', 'boolean'],
            ];
        }
        return [
            'code'   => ['required', 'max:50', Rule::unique('sys_semesters', 'code')->whereNull('deleted_at')],
            'name'   => ['required', 'max:50'],
            'status' => ['nullable', 'boolean'],
        ];
    }
}
