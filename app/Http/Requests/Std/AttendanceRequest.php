<?php

namespace App\Http\Requests\Std;

use App\Services\Std\AttendanceManualServices;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi input manual absensi siswa (tambah & ubah).
 *
 * - Hadir / Toleransi / Lambat : jam masuk wajib, jam keluar opsional
 * - Izin / Sakit   : keterangan wajib, dokumen opsional
 * - Alpa           : tanpa jam & dokumen
 * Aturan "satu absensi per siswa per hari" & jadwal absensi dicek di service
 * (butuh data person & jadwal).
 */
class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $status    = $this->input('status');
        $needsTime = in_array($status, ['Hadir', 'Toleransi', 'Lambat'], true);
        $needsNote = in_array($status, ['Izin', 'Sakit'], true);
        $time      = 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

        return [
            'student_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status'     => ['required', Rule::in(AttendanceManualServices::STATUSES)],
            'check_in'   => [$needsTime ? 'required' : 'nullable', $time],
            'check_out'  => ['nullable', $time, function ($attribute, $value, $fail) {
                if ($this->filled('check_in') && strtotime($value) < strtotime($this->input('check_in'))) {
                    $fail('Jam keluar tidak boleh lebih awal dari jam masuk.');
                }
            }],
            'note'       => [$needsNote ? 'required' : 'nullable', 'string', 'max:500'],
            'document'   => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'academic_year_id' => ['nullable', 'integer', 'exists:sys_academic_years,id'],
            'semester_id'      => ['nullable', 'integer', 'exists:sys_semesters,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'student_id'       => 'Siswa',
            'date'             => 'Tanggal',
            'status'           => 'Status',
            'check_in'         => 'Jam masuk',
            'check_out'        => 'Jam keluar',
            'note'             => 'Keterangan',
            'document'         => 'Dokumen',
            'academic_year_id' => 'Tahun ajaran',
            'semester_id'      => 'Semester',
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal'   => 'Tanggal tidak boleh melebihi hari ini.',
            'check_in.regex'         => 'Format jam masuk tidak valid.',
            'check_out.regex'        => 'Format jam keluar tidak valid.',
            'document.mimes'         => 'Dokumen harus berupa jpg, jpeg, png, atau pdf.',
            'document.max'           => 'Ukuran dokumen maksimal 2 MB.',
        ];
    }
}