<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AchievementCategoryRequest extends FormRequest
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
            'achievement_severity_id' => ['required', Rule::exists('edu_achievement_severities', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:50', Rule::unique('edu_achievement_categories', 'code')->where('school_institution_id', lembaga()->id)->ignore($this->route('id'))->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'point' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
