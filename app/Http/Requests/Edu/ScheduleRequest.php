<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Edu\JournalSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;
use Illuminate\Support\Facades\Log;

class ScheduleRequest extends FormRequest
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
            'subject_id' => 'required|exists:edu_subjects,id',
            'start_session_time_id' => 'required|exists:edu_session_times,id',
            'end_session_time_id' => 'required|exists:edu_session_times,id',
            'day_of_week' => 'required|integer|between:0,6',
            // 'personnel_id' => 'required|exists:edu_personnels,id',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',

            'class_id' => [
                'required',
                'exists:std_classes,id',
                function ($attribute, $value, $fail) {

                    $exists = DB::table('edu_journal_schedules')
                        ->where('class_id', $value)
                        ->where('day_of_week', request('day_of_week'))
                        ->where(function ($query) {
                            $query
                                ->whereBetween('start_session_time_id', [
                                    request('start_session_time_id'),
                                    request('end_session_time_id'),
                                ])
                                ->orWhereBetween('end_session_time_id', [
                                    request('start_session_time_id'),
                                    request('end_session_time_id'),
                                ])
                                ->orWhere(function ($q) {
                                    $q->where('start_session_time_id', '<=', request('start_session_time_id'))
                                    ->where('end_session_time_id', '>=', request('end_session_time_id'));
                                });
                        })
                        ->exists();

                    if ($exists) {
                        $fail('Jadwal kelas ini bentrok dengan jadwal yang sudah ada.');
                    }
                },
            ],

            'personnel_id' => [
            'required',
            'exists:edu_personnels,id',
            function ($attribute, $value, $fail) {

                $exists = DB::table('edu_journal_schedules')
                    ->where('personnel_id', $value)
                    ->where('day_of_week', request('day_of_week'))
                    ->where(function ($query) {
                        $query
                            ->whereBetween('start_session_time_id', [
                                request('start_session_time_id'),
                                request('end_session_time_id'),
                            ])
                            ->orWhereBetween('end_session_time_id', [
                                request('start_session_time_id'),
                                request('end_session_time_id'),
                            ])
                            ->orWhere(function ($q) {
                                $q->where('start_session_time_id', '<=', request('start_session_time_id'))
                                ->where('end_session_time_id', '>=', request('end_session_time_id'));
                            });
                    })
                    ->exists();

                if ($exists) {
                    $fail('Pengajar sudah memiliki jadwal di jam tersebut pada kelas lain.');
                }
            },
        ],
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.required' => 'Mata pelajaran harus dipilih',
            'subject_id.exists' => 'Mata pelajaran tidak valid',
            'start_session_time_id.required' => 'Jam mulai harus dipilih',
            'start_session_time_id.exists' => 'Jam mulai tidak valid',
            'end_session_time_id.required' => 'Jam selesai harus dipilih',
            'end_session_time_id.exists' => 'Jam selesai tidak valid',
            'day_of_week.required' => 'Hari harus dipilih',
            'day_of_week.integer' => 'Hari harus berupa angka',
            'day_of_week.between' => 'Hari harus antara 0-6',
            'class_id.required' => 'Kelas harus dipilih',
            'class_id.exists' => 'Kelas tidak valid',
            'personnel_id.required' => 'Guru/Pengajar harus dipilih',
            'personnel_id.exists' => 'Guru/Pengajar tidak valid',
            'description.max' => 'Deskripsi maksimal 500 karakter'
        ];
    }

    /**
     * Custom validation menggunakan after hook
     */
    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $this->validateNoOverlappingSchedule($validator);
            // $this->validateEndTimeAfterStartTime($validator);
        });
    }


    /**
     * Validasi untuk mencegah session time yang tumpang tindih pada hari dan kelas yang sama
     */
    private function validateNoOverlappingSchedule(Validator $validator)
    {
        $dayOfWeek = $this->input('day_of_week');
        $classId = $this->input('class_id');
        $startSessionTimeId = $this->input('start_session_time_id');
        $endSessionTimeId = $this->input('end_session_time_id');
        $scheduleId = $this->route('id'); // ID untuk update (null untuk create) - route parameter adalah {id}

        Log::info('Validasi Schedule Start', [
            'dayOfWeek' => $dayOfWeek,
            'classId' => $classId,
            'startSessionTimeId' => $startSessionTimeId,
            'endSessionTimeId' => $endSessionTimeId,
            'scheduleId' => $scheduleId
        ]);

        if (!$dayOfWeek || !$classId || !$startSessionTimeId || !$endSessionTimeId) {
            Log::warning('Validasi Schedule Skip - Data Incomplete');
            return; // Skip jika data belum lengkap
        }

        // Query untuk cek schedule yang sudah ada di hari dan kelas yang sama
        $query = JournalSchedule::where('day_of_week', $dayOfWeek)
            ->where('class_id', $classId)
            ->whereNull('deleted_at'); // Exclude soft deleted

        // Untuk update, exclude schedule yang sedang diedit
        if ($scheduleId) {
            $query->where('id', '!=', $scheduleId);
        }

        $existingSchedules = $query->with('startSessionTime', 'endSessionTime')->get();
        
        Log::info('Existing Schedules Found', [
            'count' => $existingSchedules->count()
        ]);

        // Cek apakah ada overlap dengan schedule yang sudah ada
        foreach ($existingSchedules as $existing) {
            $existStart = (int)$existing->start_session_time_id;
            $existEnd = (int)$existing->end_session_time_id;
            $newStart = (int)$startSessionTimeId;
            $newEnd = (int)$endSessionTimeId;

            Log::info('Checking Overlap', [
                'existStart' => $existStart,
                'existEnd' => $existEnd,
                'newStart' => $newStart,
                'newEnd' => $newEnd
            ]);

            // Cek tumpang tindih: jika ada irisan antara range
            // Tumpang tindih terjadi jika: newStart <= existEnd AND newEnd > existStart
            // Contoh:
            // - Existing: 1-2, New: 2-3 → newStart(2) <= existEnd(2) = TRUE AND newEnd(3) > existStart(1) = TRUE → OVERLAP
            // - Existing: 1-2, New: 1-2 → newStart(1) <= existEnd(2) = TRUE AND newEnd(2) > existStart(1) = TRUE → OVERLAP
            // - Existing: 1-2, New: 3-4 → newStart(3) <= existEnd(2) = FALSE → NO OVERLAP
            if ($newStart <= $existEnd && $newEnd > $existStart) {
                Log::warning('Overlap Detected');
                
                $validator->errors()->add(
                    'start_session_time_id',
                    "Jadwal sudah ada pada hari dan kelas yang sama dari jam ke-{$existing->startSessionTime->time_period} sampai jam ke-{$existing->endSessionTime->time_period}. Mohon pilih jam pelajaran yang tidak tumpang tindih."
                );
                break; // Hanya tampilkan 1 error
            }
        }
    }
}

