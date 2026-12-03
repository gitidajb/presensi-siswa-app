<?php

namespace App\Http\Requests\Ppdb;

use App\Models\Ppdb\RegistrationDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $schoolId = session('lembaga')['id'] ?? null;

        return [
            'name' => [
                'required', 'string', 'max:255',
                // nama unik per lembaga, mengabaikan data terhapus (soft delete) dan data yang sedang diedit
                Rule::unique('ppdb_registration_documents', 'name')
                    ->where(fn ($q) => $q->where('school_institution_id', $schoolId)->whereNull('deleted_at'))
                    ->ignore($id),
            ],
            'description'          => ['nullable', 'string'],
            'is_required'          => ['required', Rule::in(array_keys(RegistrationDocument::TYPES))],
            'allowed_extensions'   => ['required', 'array', 'min:1'],
            'allowed_extensions.*' => ['required', Rule::in(array_keys(RegistrationDocument::EXTENSIONS))],
            'max_size_kb'          => ['required', 'integer', 'min:100', 'max:10240'],
            'sort_order'           => ['required', 'integer', 'min:0'],
            'is_active'            => ['required', Rule::in([0, 1])],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'               => 'nama dokumen',
            'description'        => 'deskripsi',
            'is_required'        => 'jenis dokumen',
            'allowed_extensions' => 'format file',
            'max_size_kb'        => 'ukuran maksimal',
            'sort_order'         => 'urutan',
            'is_active'          => 'status',
        ];
    }
}
