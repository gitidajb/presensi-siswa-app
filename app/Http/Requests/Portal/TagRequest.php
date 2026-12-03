<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class TagRequest extends FormRequest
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
        $roles = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:portal_tags,slug'],
            'color' => ['required', 'string', 'max:255'],
        ];

         if ($this->id) {
            $roles['slug'] = ['required', 'string', 'max:255', 'unique:portal_tags,slug,'.$this->id];
         }
        return $roles;
    }
}
