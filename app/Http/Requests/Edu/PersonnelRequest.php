<?php

namespace App\Http\Requests\Edu;

use App\Models\Sys\Role as SysRole;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonnelRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $personnelId = $this->route('id');
        $rules = [
            'nip' => 'required|string|max:20|unique:edu_personnels,nip',
            'name' => 'required|string|max:100',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:100',
            'birth_date' => 'required|date|before:today',
            'address' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'email' => 'required|email|max:100|unique:edu_personnels,email',
            'status' => 'required|in:active,on leave,left,retired',
            'hire_date' => 'required|date|before:today',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'division' => 'required|array|min:1',
            'division.*' => ['distinct', $this->scopedExists('core_roles')],
            'subjects' => 'required|array|min:1',
            'subjects.*' => ['distinct', $this->scopedExists('edu_subjects')],
        ];

        if ($personnelId) {
            $rules['nip'] = "required|string|max:20|unique:edu_personnels,nip,{$personnelId}";
            $rules['email'] = "required|email|max:100|unique:edu_personnels,email,{$personnelId}";
        }

        // Akun login: hanya divalidasi bila diaktifkan dan user berhak mengelola akun
        if ($this->wantsAccount()) {
            $userId = $this->existingAccount()?->id;

            $rules['account_username'] = ['required', 'string', 'min:4', 'max:255', Rule::unique('users', 'username')->ignore($userId)];
            $rules['account_password'] = [$userId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'];
            $rules['account_role_id']  = ['required', 'integer'];
            $rules['account_status']   = ['required', Rule::in(['active', 'inactive', 'out'])];
        }

        return $rules;
    }

    /**
     * Select2 multiple bisa ikut mengirim nilai kosong (mis. opsi placeholder terpilih),
     * yang membuat division.0 / subjects.0 dianggap tidak valid. Nilai kosong dibuang dulu.
     */
    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_array($v)
            ? array_values(array_filter($v, fn ($x) => $x !== null && $x !== ''))
            : $v;

        $this->merge([
            'division' => $clean($this->input('division')),
            'subjects' => $clean($this->input('subjects')),
        ]);
    }

    /** Data harus ada, belum dihapus (soft delete), dan milik lembaga aktif. */
    protected function scopedExists(string $table)
    {
        $rule = Rule::exists($table, 'id')->whereNull('deleted_at');

        if ($schoolId = lembaga()?->id) {
            $rule->where('school_institution_id', $schoolId);
        }

        return $rule;
    }

    /** Apakah form ini mengelola akun (switch aktif + user punya izin ubah modul Users). */
    public function wantsAccount(): bool
    {
        return $this->boolean('create_account') && Rbac::can('edit', 'sys.users');
    }

    /** Akun yang sudah tertaut ke personnel ini (null pada tambah data). */
    public function existingAccount(): ?User
    {
        $id = $this->route('id');

        return $id ? User::query()->where('personnel_id', $id)->first() : null;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (!$this->wantsAccount()) {
                return;
            }

            $existing = $this->existingAccount();

            // Email personnel dipakai juga sebagai email akun
            if (!$v->errors()->has('email') && $this->filled('email')) {
                $taken = User::query()->where('email', $this->input('email'))
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->exists();
                if ($taken) {
                    $v->errors()->add('email', 'Email sudah dipakai akun lain.');
                }
            }

            if ($v->errors()->has('account_role_id')) {
                return;
            }

            // Role dibatasi global scope ke lembaga aktif
            $role = SysRole::query()->find($this->input('account_role_id'));
            if (!$role) {
                $v->errors()->add('account_role_id', 'Role tidak ditemukan pada lembaga ini.');
            } elseif ($role->is_main && !Rbac::isSuper($this->user())) {
                $v->errors()->add('account_role_id', 'Anda tidak diizinkan memberikan role utama.');
            }
        });
    }

    public function messages()
    {
        return [
            'nip.unique' => 'NIP sudah digunakan',
            'email.unique' => 'Email sudah digunakan',
            'email.email' => 'Email tidak valid',
            'birth_place.required' => 'Tempat lahir harus diisi',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini',
            'hire_date.before' => 'Tanggal masuk harus sebelum hari ini',
            'avatar.image' => 'File harus berupa gambar',
            'account_username.unique' => 'Username sudah digunakan',
            'account_username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, dan strip',
            'account_username.min' => 'Username minimal 4 karakter',
            'account_password.min' => 'Password minimal 8 karakter',
            'account_password.confirmed' => 'Konfirmasi password tidak sama',
            'account_password.required' => 'Password wajib diisi untuk akun baru',
            'account_role_id.required' => 'Role akun harus dipilih',
            'avatar.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif',
            'avatar.max' => 'Ukuran foto maksimal 2 MB',
            'nip.required' => 'NIP harus diisi',
            'name.required' => 'Nama harus diisi',
            'gender.required' => 'Jenis kelamin harus dipilih',
            'gender.in' => 'Jenis kelamin tidak valid',
            'birth_date.required' => 'Tanggal lahir harus diisi',
            'address.required' => 'Alamat harus diisi',
            'phone_number.required' => 'No. telepon harus diisi',
            'email.required' => 'Email harus diisi',
            'status.required' => 'Status harus dipilih',
            'status.in' => 'Status tidak valid',
            'hire_date.required' => 'Tanggal masuk harus diisi',
            'division.required' => 'Divisi harus dipilih',
            'division.min' => 'Divisi harus dipilih',
            'division.*.exists' => 'Divisi yang dipilih tidak valid',
            'division.*.distinct' => 'Divisi tidak boleh dipilih dua kali',
            'subjects.required' => 'Mapel harus dipilih',
            'subjects.min' => 'Mapel harus dipilih',
            'subjects.*.exists' => 'Mapel yang dipilih tidak valid',
            'subjects.*.distinct' => 'Mapel tidak boleh dipilih dua kali',
        ];
    }
}