<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => is_string($this->username) ? trim($this->username) : $this->username,
            'email'    => is_string($this->email) ? trim($this->email) : $this->email,
        ]);
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'username'     => ['required', 'string', 'min:3', 'max:255', Rule::unique('users', 'username')->ignore($id)],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'gender'       => ['required', Rule::in(['male', 'female'])],
            'avatar'       => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username'     => 'username',
            'email'        => 'email',
            'phone_number' => 'nomor telepon',
            'gender'       => 'jenis kelamin',
            'avatar'       => 'foto',
        ];
    }

    public function messages(): array
    {
        return [
            'required'       => ':attribute wajib diisi.',
            'username.min'   => 'Username minimal :min karakter.',
            'username.regex' => 'Username tidak boleh mengandung spasi.',
            'unique'         => ':attribute sudah digunakan.',
            'email'          => 'Format email tidak valid.',
            'max.string'     => ':attribute maksimal :max karakter.',
            'avatar.uploaded'   => 'Foto gagal diunggah. Ukuran file mungkin melebihi batas server.',
            'avatar.image'      => 'Foto harus berupa gambar.',
            'avatar.mimes'      => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max'        => 'Ukuran foto maksimal 2MB.',
            'avatar.dimensions' => 'Dimensi foto terlalu besar (maksimal 8000 piksel).',
            'gender.in'      => 'Jenis kelamin tidak valid.',
        ];
    }
}