<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class SectionRequest extends FormRequest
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
        $roles['title']             = ['required', 'string', 'max:255'];
        $roles['description']       = ['required', 'string', 'max:255'];
        $roles['portal_menu_id']       = ['required', 'exists:portal_menus,id'];
        return $roles;
    }
}
