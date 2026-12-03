<?php

namespace App\Http\Requests;

use App\Models\Sys\Role;
use App\Services\Core\ImageUploadService;
use App\Support\Rbac;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id     = $this->route('id');   // ada hanya pada route update
        $update = $id !== null;

        return [
            'username'     => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($id)],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'gender'       => ['required', Rule::in(['male', 'female'])],
            'role_id'      => ['required', 'integer'],
            'password'     => [$update ? 'nullable' : 'required', 'string', 'min:8'],
            'personnel_id' => ['nullable', 'exists:edu_personnels,id'],
            'status'       => ['required', Rule::in(['active', 'inactive', 'out'])],
            'avatar'       => (new ImageUploadService())->rules(),   // foto sudah di-crop & dikompres di browser (<= 1 MB)
        ];
    }

    public function messages(): array
    {
        return (new ImageUploadService())->messages('avatar', 'Foto');
    }

    public function attributes(): array
    {
        return [
            'username'     => 'username',
            'phone_number' => 'nomor telepon',
            'gender'       => 'jenis kelamin',
            'role_id'      => 'role',
            'personnel_id' => 'personnel',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->has('role_id')) {
                return;
            }

            // Role dibatasi global scope ke lembaga aktif
            $role = Role::query()->find($this->input('role_id'));

            if (!$role) {
                $v->errors()->add('role_id', 'Role tidak ditemukan pada lembaga ini.');
                return;
            }

            if ($role->is_main && !Rbac::isSuper($this->user())) {
                $v->errors()->add('role_id', 'Anda tidak diizinkan memberikan role utama.');
            }
        });
    }
}