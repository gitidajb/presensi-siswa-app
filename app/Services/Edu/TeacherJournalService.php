<?php

namespace App\Services\Edu;

use App\Models\Edu\JournalSchedule;
use App\Models\Edu\JournalAttendance;
use App\Models\Edu\JurnalStudentAttendance;
use App\Models\Std\Student;
use App\Models\Std\StdClass;
use App\Models\Core\Person;
use Illuminate\Support\Facades\DB;

use function Symfony\Component\Clock\now;

class TeacherJournalService
{
    /**
     * Get teacher's schedules organized by day and time
     * Returns: [$dayIndex][$timeId][$classId] = schedule with class info
     */
    public function getSchedulesByWeek()
    {
        $schedules = JournalSchedule::with([
            'subject',
            'startSessionTime',
            'endSessionTime',
            'personnel',
        ])->where('is_active', true)
            ->orderBy('day_of_week', 'asc')
            ->orderBy('start_session_time_id', 'asc')
            ->get();

        // Struktur: [$dayIndex][$sessionTimeId][$classId] = schedule
        $structured = [];

        foreach ($schedules as $schedule) {
            $dayIndex = $schedule->day_of_week; // 0=Minggu, 1=Senin, ..., 6=Sabtu
            $timeId = $schedule->start_session_time_id;

            if (!isset($structured[$dayIndex])) {
                $structured[$dayIndex] = [];
            }
            if (!isset($structured[$dayIndex][$timeId])) {
                $structured[$dayIndex][$timeId] = [];
            }

            $structured[$dayIndex][$timeId][$schedule->class_id] = [
                'schedule' => $schedule,
                'personnel' => $schedule->personnel,
                'subject' => $schedule->subject,
                'timeRange' => "{$schedule->startSessionTime->start_time} - {$schedule->endSessionTime->end_time}",
            ];
        }

        ksort_order($structured);
        foreach ($structured as &$days) {
            ksort_order($days);
        }

        return $structured;
    }

    /**
     * Get teacher's today schedules
     */
    public function getTodaySchedules()
    {
        // Get today's day of week (0=Senin, 1=Selasa, ..., 6=Minggu)
        $daysOfWeek = [
            'Munday' => 0, 
            'Tuesday' => 1, 
            'Wednesday' => 2, 
            'Thursday' => 3, 
            'Friday' => 4, 
            'Saturday' => 5, 
            'Sunday' => 6
        ];
        // Sunday, Monday, ..., Saturday
        $today = $daysOfWeek[now()->format('l')];

        return JournalSchedule::with([
            'stdClass',
            'subject',
            'startSessionTime',
            'endSessionTime',
            'personnel',
        ])
            ->where('day_of_week', $today)
            ->where('is_active', true)
            ->orderBy('start_session_time_id', 'asc')
            ->get();
    }

    /**
     * Get students in a specific class
     */
    public function getStudentsByClass($request)
    {
        return Student::where('class_id', $request->class_id)
            ->where('status', 'aktif')
            ->get();
    }

    /**
     * Get attendance record for a specific schedule
     */
    public function getAttendanceByScheduleAndDate($scheduleId, $date)
    {
        return JournalAttendance::with('studentAttendances')
            ->where('journal_schedule_id', $scheduleId)
            ->where('date', $date)
            ->first();
    }

    /**
     * Create or update attendance record
     */
    public function saveAttendance($request)
    {
        try {
            DB::beginTransaction();

            // Get schedule info
            $schedule = JournalSchedule::findOrFail($request->journal_schedule_id);
            $personnel = Person::findOrFail($schedule->personnel_id);

            // Find or create attendance record
            $attendance = JournalAttendance::updateOrCreate(
                [
                    'journal_schedule_id' => $request->journal_schedule_id,
                    'date' => $request->date,
                ],
                [
                    'person_id' => $schedule->personnel_id,
                    'session_time_id' => $request->session_time_id,
                    'subject' => $schedule->subject->name ?? '',
                    'topic' => $request->topic ?? '',
                    'note' => $request->note ?? '',
                ]
            );

            // Save student attendance records
            if (isset($request->students) && is_array($request->students)) {
                foreach ($request->students as $studentId => $status) {
                    JurnalStudentAttendance::updateOrCreate(
                        [
                            'journal_attendance_id' => $attendance->id,
                            'student_id' => $studentId,
                        ],
                        [
                            'status' => $status,
                            'note' => $request->student_notes[$studentId] ?? null,
                        ]
                    );
                }
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Attendance saved successfully',
                'data' => $attendance->load('studentAttendances'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Error saving attendance: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get attendance history for a schedule
     */
    public function getAttendanceHistory($scheduleId, $limit = 10)
    {
        return JournalAttendance::with('studentAttendances')
            ->where('journal_schedule_id', $scheduleId)
            ->orderBy('date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get attendance statistics for a student in a schedule
     */
    public function getStudentAttendanceStats($scheduleId, $studentId)
    {
        $records = JurnalStudentAttendance::whereHas('journalAttendance', function ($q) use ($scheduleId) {
            $q->where('journal_schedule_id', $scheduleId);
        })
            ->where('student_id', $studentId)
            ->get();

        return [
            'hadir' => $records->where('status', 'hadir')->count(),
            'izin' => $records->where('status', 'izin')->count(),
            'sakit' => $records->where('status', 'sakit')->count(),
            'alpa' => $records->where('status', 'alpa')->count(),
            'total' => $records->count(),
        ];
    }

    /**
     * Get attendance for editing
     */
    public function edit($id)
    {
        $attendance = JournalAttendance::with('studentAttendances', 'journalSchedule', 'sessionTime')
            ->findOrFail($id);

        return [
            'success' => true,
            'data' => $attendance,
            'students' => $this->getStudentsByClass($attendance->journalSchedule->class_id),
        ];
    }

    /**
     * Update attendance record
     */
    public function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $attendance = JournalAttendance::findOrFail($id);

            // Update attendance record
            $attendance->update($request->validated());

            // Update student attendance records
            if (isset($request->students) && is_array($request->students)) {
                foreach ($request->students as $studentId => $status) {
                    JurnalStudentAttendance::updateOrCreate(
                        [
                            'journal_attendance_id' => $attendance->id,
                            'student_id' => $studentId,
                        ],
                        [
                            'status' => $status,
                            'note' => $request->student_notes[$studentId] ?? null,
                        ]
                    );
                }
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Attendance updated successfully',
                'data' => $attendance->load('studentAttendances'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Error updating attendance: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Delete attendance record
     */
    public function destroy($id)
    {
        try {
            $attendance = JournalAttendance::findOrFail($id);
            
            // Soft delete student attendances
            $attendance->studentAttendances()->delete();
            
            // Soft delete attendance
            $attendance->delete();

            return [
                'success' => true,
                'message' => 'Attendance deleted successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error deleting attendance: ' . $e->getMessage(),
            ];
        }
    }
}
