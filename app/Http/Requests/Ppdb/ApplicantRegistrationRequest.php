<?php

namespace App\Http\Requests\Ppdb;

use App\Models\Ppdb\RegistrationDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplicantRegistrationRequest extends FormRequest
{
    protected $documentsCache = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nik' => preg_replace('/\D/', '', (string) $this->input('nik')),
            'family_card_number' => preg_replace('/\D/', '', (string) $this->input('family_card_number')),
            'phone_number' => preg_replace('/[\s\-]/', '', (string) $this->input('phone_number')),
        ]);
    }

    public function rules(): array
    {
        $institutionId = optional(lembaga())->id;

        $rules = [
            // Step 1: data pribadi
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', 'unique:ppdb_applicants,nik'],
            'family_card_number' => ['required', 'digits:16'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'birth_certificate_number' => ['nullable', 'string', 'max:255'],
            'religion' => ['required', Rule::in(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'])],
            'citizenship' => ['required', Rule::in(['WNI', 'WNA'])],
            'registration_schedule_id' => ['nullable', 'integer'],
            'major_id' => [
                'nullable',
                'integer',
                Rule::exists('sys_majors', 'id')->where(function ($q) use ($institutionId) {
                    $q->where('school_institution_id', $institutionId)
                        ->where('is_active', true)
                        ->whereNull('deleted_at');
                }),
            ],

            // Step 2: address & kontak
            'address' => ['required', 'string', 'max:1000'],
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['required', 'string', 'max:5'],
            'hamlet' => ['nullable', 'string', 'max:255'],
            'village' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'digits_between:4,10'],
            'phone_number' => ['required', 'regex:/^(\+62|62|0)[0-9]{8,13}$/'],
            'email' => ['nullable', 'email', 'max:255'],

            // Step 3: orang tua / wali
            'father_name' => ['nullable', 'string', 'max:255'],
            'father_nik' => ['nullable', 'digits:16'],
            'father_education' => ['nullable', 'string', 'max:255'],
            'father_occupation' => ['nullable', 'string', 'max:255'],
            'father_income' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'mother_nik' => ['nullable', 'digits:16'],
            'mother_education' => ['nullable', 'string', 'max:255'],
            'mother_occupation' => ['nullable', 'string', 'max:255'],
            'mother_income' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_nik' => ['nullable', 'digits:16'],
            'guardian_education' => ['nullable', 'string', 'max:255'],
            'guardian_occupation' => ['nullable', 'string', 'max:255'],
            'guardian_income' => ['nullable', 'string', 'max:255'],

            // Step 4: fisik & transportasi
            'height_cm' => ['nullable', 'integer', 'between:1,250'],
            'weight_kg' => ['nullable', 'integer', 'between:1,300'],
            'head_circumference_cm' => ['nullable', 'integer', 'between:1,100'],
            'siblings_count' => ['nullable', 'integer', 'between:0,50'],
            'distance_to_school_km' => ['nullable', 'numeric', 'between:0,999.99'],
            'travel_hours' => ['nullable', 'integer', 'between:0,24'],
            'travel_minutes' => ['nullable', 'integer', 'between:0,59'],

            // Step 5: prestasi & bantuan
            'achievement_name' => ['nullable', 'string', 'max:255'],
            'achievement_level' => ['nullable', 'string', 'max:255'],
            'achievement_year' => ['nullable', 'digits:4'],
            'kks_number' => ['nullable', 'string', 'max:255'],
            'pkh_number' => ['nullable', 'string', 'max:255'],
            'kip_number' => ['nullable', 'string', 'max:255'],

            // Step 6: asal sekolah
            'previous_school_name' => ['required', 'string', 'max:255'],
            'exam_number' => ['nullable', 'string', 'max:255'],
            'diploma_number' => ['nullable', 'string', 'max:255'],
            'skhun_number' => ['nullable', 'string', 'max:255'],

            // Step 7: pernyataan & dokumen
            'pernyataan' => ['accepted'],
            'documents' => ['nullable', 'array'],
        ];

        // Aturan dokumen mengikuti pengaturan admin (wajib/opsional, ekstensi, ukuran maksimal)
        foreach ($this->activeDocuments() as $doc) {
            $rules['documents.' . $doc->id] = $doc->uploadRules();
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar. Gunakan token register jika Anda sudah mendaftar.',
            'family_card_number.digits' => 'Nomor Kartu Keluarga harus 16 digit angka.',
            'father_nik.digits' => 'NIK ayah harus 16 digit angka.',
            'mother_nik.digits' => 'NIK ibu harus 16 digit angka.',
            'guardian_nik.digits' => 'NIK wali harus 16 digit angka.',
            'phone_number.regex' => 'Nomor HP tidak valid. Contoh: 08xxxxxxxxxx.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'pernyataan.accepted' => 'Anda harus menyetujui pernyataan kebenaran data.',
            'achievement_year.digits' => 'Tahun prestasi harus 4 digit.',
            'major_id.exists' => 'Jurusan yang dipilih tidak tersedia.',
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'full_name' => 'nama lengkap',
            'family_card_number' => 'nomor KK',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'birth_certificate_number' => 'nomor akta',
            'gender' => 'jenis kelamin',
            'postal_code' => 'kode pos',
            'phone_number' => 'nomor HP',
            'previous_school_name' => 'asal sekolah',
            'major_id' => 'jurusan',
        ];

        foreach ($this->activeDocuments() as $doc) {
            $attributes['documents.' . $doc->id] = 'dokumen ' . $doc->name;
        }

        return $attributes;
    }

    /**
     * Dokumen persyaratan aktif milik lembaga ini.
     */
    public function activeDocuments()
    {
        return $this->documentsCache ??= RegistrationDocument::active()
            ->where('ppdb_registration_documents.school_institution_id', optional(lembaga())->id)
            ->ordered()
            ->get();
    }
}