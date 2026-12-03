<?php

namespace App\Http\Requests\Ppdb;

use App\Models\Ppdb\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $institutionId = optional(lembaga())->id;

        return [
            'key' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('ppdb_settings', 'key')
                    ->where('school_institution_id', $institutionId)
                    ->ignore($id),
            ],
            'value' => ['nullable', 'string'],
            'file'  => [
                'nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf',
                function ($attribute, $file, $fail) {
                    $isPdf = strtolower($file->getClientOriginalExtension()) === 'pdf';

                    // key berisi gambar (hero_image dkk.) tidak boleh diisi PDF
                    if ($isPdf && Setting::isImageKey($this->input('key', $this->existingKey()))) {
                        return $fail('Key ini hanya menerima foto (JPG, PNG, atau WEBP).');
                    }

                    // batasi dimensi agar proses resize tidak kehabisan memori
                    if (!$isPdf) {
                        $info = @getimagesize($file->getRealPath());
                        if ($info && max($info[0], $info[1]) > 8000) {
                            $fail('Dimensi foto terlalu besar (maksimal 8000 piksel).');
                        }
                    }
                },
            ],
        ];
    }

    /** Key setting yang sedang diedit (form edit mengirim key readonly, tetapi jangan bergantung padanya). */
    protected function existingKey(): ?string
    {
        $id = $this->route('id');

        return $id ? Setting::find($id)?->key : null;
    }

    public function messages(): array
    {
        return [
            'key.regex'   => 'Key hanya boleh huruf kecil, angka, dan garis bawah (_).',
            'key.unique'  => 'Key sudah dipakai.',
            'file.max'    => 'Ukuran file maksimal 5 MB.',
            'file.mimes'  => 'File harus berformat JPG, PNG, WEBP, atau PDF.',
        ];
    }

    public function attributes(): array
    {
        return ['key' => 'key', 'value' => 'value', 'file' => 'file'];
    }
}