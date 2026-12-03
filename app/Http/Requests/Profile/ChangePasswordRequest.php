<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'old_password' => ['required', 'string', 'current_password'],
            // "confirmed" otomatis mencocokkan dengan field new_password_confirmation
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:old_password'],
            'new_password_confirmation' => ['required'],
        ];
    }

    public function attributes(): array
    {
        return [
            'old_password'              => 'password lama',
            'new_password'              => 'password baru',
            'new_password_confirmation' => 'konfirmasi password',
        ];
    }

    public function messages(): array
    {
        return [
            'required'                       => ':attribute wajib diisi.',
            'old_password.current_password'  => 'Password lama tidak sesuai.',
            'new_password.min'               => 'Password baru minimal :min karakter.',
            'new_password.confirmed'         => 'Konfirmasi password tidak sama dengan password baru.',
            'new_password.different'         => 'Password baru tidak boleh sama dengan password lama.',
        ];
    }
}
