<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;

class TeacherJournalRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'journal_schedule_id' => 'required|exists:edu_journal_schedules,id',
            'session_time_id' => 'required|exists:edu_session_times,id',
            'date' => 'required|date',
            'topic' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'students' => 'required|array',
            'students.*' => 'required|in:hadir,izin,sakit,alpa',
            'student_notes' => 'nullable|array',
            'student_notes.*' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'journal_schedule_id.required' => 'Jadwal tidak boleh kosong',
            'journal_schedule_id.exists' => 'Jadwal tidak ditemukan',
            'session_time_id.required' => 'Jam pelajaran tidak boleh kosong',
            'session_time_id.exists' => 'Jam pelajaran tidak ditemukan',
            'date.required' => 'Tanggal tidak boleh kosong',
            'date.date' => 'Format tanggal tidak valid',
            'students.required' => 'Data siswa tidak boleh kosong',
            'students.*.in' => 'Status kehadiran harus: hadir, izin, sakit, atau alpa',
        ];
    }
}
