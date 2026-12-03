<?php

namespace App\Http\Requests\Std;

use App\Services\Core\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return (new ImageUploadService())->messages('avatar', 'Foto siswa') + [
            'documents.*.file.file'     => 'File dokumen harus berupa file.',
            'documents.*.file.uploaded' => 'File dokumen gagal diunggah. Ukuran file mungkin melebihi batas server.',
            'documents.*.file.mimes'    => 'File dokumen harus berformat JPG, PNG, WEBP, PDF, DOC, atau DOCX.',
            'documents.*.file.max'      => 'Ukuran file dokumen maksimal 5 MB.',
            'major_id.exists'                   => 'Jurusan yang dipilih tidak ditemukan.',
            'boarding.boarding_id.exists'         => 'Asrama yang dipilih tidak ditemukan.',
            'boarding.exited_at.after_or_equal'   => 'Tanggal keluar asrama tidak boleh sebelum tanggal masuk.',
        ];
    }

    public function rules(): array
    {
        // ============ [IMPORT] ============
        if ($this->routeIs('std.student.import')) {
            return [
                'file' => ['required', 'mimes:xls,xlsx,csv'],
            ];
        }

        // ============ [RESEND] ============
        if ($this->routeIs('std.student.resend')) {
            return [
                'class_name'        => ['required', 'exists:std_classes,name'], // disesuaikan ke tabel class
                'full_name'         => ['required'],
                'student_number'    => ['nullable', 'unique:std_students,student_number'],
                'student_code'      => ['nullable', 'unique:std_students,student_code'],
                'phone_number'      => ['nullable', 'unique:std_students,phone_number'],
                // 'email'             => ['nullable', 'unique:std_students,email'],
                'place_of_birth'    => ['required'],
                'date_of_birth'     => ['required', 'date'],
                'address'           => ['required'],
                'gender'            => ['required', 'in:L,P'],
                'mother_name'       => ['nullable'],
                'father_name'       => ['nullable'],
            ];
        }

        // ============ [UPDATE / STORE] ============
        $id = $this->route('id');

        $unique = fn ($column) => Rule::unique('std_students', $column)->ignore($id)->whereNull('deleted_at');

        return [
            // --- std_students
            'name'                     => ['required', 'string', 'max:255'],
            'class_id'                 => ['required', 'exists:std_classes,id'],
            'major_id'               => ['nullable', Rule::exists('sys_majors', 'id')
                ->where('school_institution_id', lembaga()?->id)
                ->whereNull('deleted_at')],
            'gender'                   => ['required', 'in:L,P'],
            'nisn'                     => ['nullable', 'string', 'max:20', $unique('nisn')],
            'nik'                      => ['nullable', 'string', 'max:25'],
            'nipd'                     => ['nullable', 'string', 'max:30', $unique('nipd')],
            'registration_number'      => ['nullable', 'string', 'max:50'],
            'family_card_number'       => ['nullable', 'string', 'max:25'],
            'birth_certificate_number' => ['nullable', 'string', 'max:50'],
            'birth_place'              => ['nullable', 'string', 'max:255'],
            'birth_date'               => ['nullable', 'date'],
            'religion'                 => ['nullable', 'string', 'max:255'],
            'special_needs'            => ['nullable', 'string', 'max:255'],
            'phone'                    => ['nullable', 'string', 'max:30'],
            'mobile'                   => ['nullable', 'string', 'max:30'],
            'email'                    => ['nullable', 'email', 'max:255'],
            'birth_order'              => ['nullable', 'integer', 'min:0', 'max:65535'],
            'siblings_count'           => ['nullable', 'integer', 'min:0', 'max:65535'],
            'siblings_description'     => ['nullable', 'string', 'max:255'],
            'skhun_number'             => ['nullable', 'string', 'max:255'],
            'exam_participant_number'  => ['nullable', 'string', 'max:255'],
            'diploma_number'           => ['nullable', 'string', 'max:255'],
            'latitude'                 => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'                => ['nullable', 'numeric', 'between:-180,180'],
            'status'                   => ['nullable', 'in:Aktif,Non Aktif,Mutasi,Lulus'],
            'status_date'              => ['nullable', 'date'],
            'notes'                    => ['nullable', 'string'],
            'avatar'                   => (new ImageUploadService())->rules(),

            // --- std_student_addresses
            'addresses.*.address'      => ['nullable', 'string'],
            'addresses.*.rt'           => ['nullable', 'string', 'max:10'],
            'addresses.*.rw'           => ['nullable', 'string', 'max:10'],
            'addresses.*.hamlet'        => ['nullable', 'string', 'max:255'],
            'addresses.*.village'      => ['nullable', 'string', 'max:255'],
            'addresses.*.district'     => ['nullable', 'string', 'max:255'],
            'addresses.*.regency'      => ['nullable', 'string', 'max:255'],
            'addresses.*.province'     => ['nullable', 'string', 'max:255'],
            'addresses.*.postal_code'  => ['nullable', 'string', 'max:10'],
            'addresses.*.latitude'     => ['nullable', 'numeric', 'between:-90,90'],
            'addresses.*.longitude'    => ['nullable', 'numeric', 'between:-180,180'],
            'addresses.*.notes'        => ['nullable', 'string'],

            // --- std_student_parents
            'parents.*.name'           => ['nullable', 'string', 'max:255'],
            'parents.*.nik'            => ['nullable', 'string', 'max:25'],
            'parents.*.birth_date'     => ['nullable', 'date'],
            'parents.*.birth_year'     => ['nullable', 'integer', 'between:1900,2100'],
            'parents.*.education'      => ['nullable', 'string', 'max:255'],
            'parents.*.occupation'     => ['nullable', 'string', 'max:255'],
            'parents.*.income'         => ['nullable', 'string', 'max:255'],
            'parents.*.status'         => ['nullable', 'string', 'max:255'],
            'parents.*.address'        => ['nullable', 'string'],
            'parents.*.notes'          => ['nullable', 'string'],

            // --- std_student_educations
            'education.school_name'      => ['nullable', 'string', 'max:255'],
            'education.school_address'   => ['nullable', 'string'],
            'education.education_level'  => ['nullable', 'string', 'max:255'],
            'education.graduation_year'  => ['nullable', 'integer', 'between:1900,2100'],
            'education.notes'            => ['nullable', 'string'],

            // --- std_student_enrollments
            'enrollment.academic_year_id' => ['nullable', Rule::exists('sys_academic_years', 'id')->whereNull('deleted_at')],
            'enrollment.study_group'           => ['nullable', 'string', 'max:255'],
            'enrollment.status'           => ['nullable', 'string', 'max:255'],
            'enrollment.enrolled_at'      => ['nullable', 'date'],
            'enrollment.ended_at'         => ['nullable', 'date'],
            'enrollment.notes'            => ['nullable', 'string'],

            // --- std_student_registrations
            'registration.registration_date' => ['nullable', 'date'],
            'registration.committee'         => ['nullable', 'string', 'max:255'],
            'registration.major_choice_1'    => ['nullable', 'string', 'max:255'],
            'registration.major_choice_2'    => ['nullable', 'string', 'max:255'],
            'registration.notes'             => ['nullable', 'string'],

            // --- std_student_measurements
            'measurement.height_cm'            => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'measurement.weight_kg'            => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'measurement.head_circumference_cm'=> ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'measurement.measurement_date'     => ['nullable', 'date'],
            'measurement.notes'                => ['nullable', 'string'],

            // --- std_student_transportations
            'transportation.living_arrangement'    => ['nullable', 'string', 'max:255'],
            'transportation.transportation'        => ['nullable', 'string', 'max:255'],
            'transportation.distance_to_school_km' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'transportation.travel_time'           => ['nullable', 'string', 'max:255'],
            'transportation.notes'                 => ['nullable', 'string'],

            // --- std_student_assistances
            'assistance.is_kps_recipient'       => ['nullable', 'in:0,1'],
            'assistance.kps_number'             => ['nullable', 'string', 'max:50'],
            'assistance.is_kip_recipient'       => ['nullable', 'in:0,1'],
            'assistance.kip_number'             => ['nullable', 'string', 'max:50'],
            'assistance.kip_name'               => ['nullable', 'string', 'max:255'],
            'assistance.kks_number'             => ['nullable', 'string', 'max:50'],
            'assistance.is_pip_eligible'        => ['nullable', 'in:0,1'],
            'assistance.pip_eligibility_reason' => ['nullable', 'string'],
            'assistance.notes'                  => ['nullable', 'string'],

            // --- std_student_bank_accounts
            'bank.bank_name'      => ['nullable', 'string', 'max:255'],
            'bank.account_number' => ['nullable', 'string', 'max:50'],
            'bank.account_holder' => ['nullable', 'string', 'max:255'],
            'bank.notes'          => ['nullable', 'string'],

            // --- std_student_boardings (asrama saat ini)
            'boarding.boarding_id' => ['nullable', Rule::exists('sys_boardings', 'id')->whereNull('deleted_at')],
            'boarding.room'        => ['nullable', 'string', 'max:50'],
            'boarding.entered_at'  => ['nullable', 'date'],
            // dibandingkan dengan tanggal masuk hanya bila tanggal masuk diisi
            'boarding.exited_at'   => array_merge(
                ['nullable', 'date'],
                $this->filled('boarding.entered_at') ? ['after_or_equal:boarding.entered_at'] : []
            ),
            'boarding.notes'       => ['nullable', 'string'],

            // --- std_student_documents (repeater)
            'documents'                    => ['nullable', 'array'],
            'documents.*.id'               => ['nullable', 'integer'],
            'documents.*._delete'          => ['nullable', 'in:0,1'],
            'documents.*.document_type'    => ['required_with:documents.*.document_number,documents.*.file', 'nullable', 'string', 'max:255'],
            'documents.*.document_number'  => ['nullable', 'string', 'max:255'],
            'documents.*.status'           => ['nullable', 'string', 'max:255'],
            'documents.*.notes'            => ['nullable', 'string'],
            'documents.*.file'             => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:5120'],
        ];
    }
}