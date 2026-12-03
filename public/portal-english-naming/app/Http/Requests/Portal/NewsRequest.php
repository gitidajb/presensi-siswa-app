<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class NewsRequest extends FormRequest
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
        // Batas upload dilonggarkan (5 MB) karena foto diperkecil & dikompres otomatis oleh ImageUploadService
        $rules['thumbnail']     = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
        $rules['slug']          = ['required', 'unique:portal_news,slug'];

        if (request()->routeIs('portal.news.update')) {
            $rules['thumbnail']     = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
            $rules['slug']          = ['required', 'unique:portal_news,slug,'.$this->id];
        }

        $rules['title']         = ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
            $wordCount = str_word_count($value);
            if ($wordCount < 10) {
                $fail("The $attribute must have at least 10 words.");
            } elseif ($wordCount > 30) {
                $fail("The $attribute must not have more than 30 words.");
            }
        }];
        $rules['content']       = ['required'];
        $rules['description']   = ['required' , 'string', function ($attribute, $value, $fail) {
            $wordCount = str_word_count($value);
            if ($wordCount < 10) {
                $fail("The $attribute must have at least 30 words.");
            } elseif ($wordCount > 100) {
                $fail("The $attribute must not have more than 100 words.");
            }
        }]; // longtext
        return $rules;
    }

    public function messages(): array
    {
        return [
            'thumbnail.required'   => 'Thumbnail wajib diunggah.',
            'thumbnail.uploaded'   => 'Thumbnail gagal diunggah. Ukuran file mungkin melebihi batas server.',
            'thumbnail.image'      => 'Thumbnail harus berupa gambar.',
            'thumbnail.mimes'      => 'Format thumbnail harus JPG, JPEG, PNG, atau WEBP.',
            'thumbnail.max'        => 'Ukuran thumbnail maksimal 5MB.',
            'thumbnail.dimensions' => 'Dimensi thumbnail terlalu besar (maksimal 8000 piksel).',
        ];
    }
}