<?php

namespace App\Http\Controllers\Edu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\TeacherJournalRequest;
use App\Services\Edu\TeacherJournalService;
use App\Models\Edu\JournalSchedule;
use App\Models\Edu\SessionTime;
use Illuminate\Http\Request;

class TeacherJournalController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.teacher-journal.';
    protected $route = 'edu.teacher-journal';
    protected $title = 'Jurnal Guru - Absensi Kelas';

    public function __construct()
    {
        $this->service = new TeacherJournalService();
    }

    /**
     * Display teacher's schedules in Kanban view with attendance marking
     */
    public function index()
    {
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        
        // Get today's schedules
        $data['schedules'] = $this->service->getTodaySchedules();
        // return $data['schedules'];
        return view($this->viewDir . 'index', $data);
    }

    public function getStudentsByClass(Request $request)
    {
        return $this->service->getStudentsByClass($request);
    }

    /**
     * Show form to mark attendance for a schedule
     */
    public function create(Request $request)
    {
        $scheduleId = $request->query('schedule_id');
        $date = $request->query('date', now()->format('Y-m-d'));
        $sessionTimeId = $request->query('session_time_id');

        if (!$scheduleId || !$sessionTimeId) {
            return response()->json([
                'success' => false,
                'message' => 'Missing required parameters'
            ], 400);
        }

        $schedule = JournalSchedule::with('subject', 'startSessionTime', 'endSessionTime', 'personnel')
            ->findOrFail($scheduleId);

        $students = $this->service->getStudentsByClass($schedule->class_id);

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule,
                'students' => $students,
                'date' => $date,
                'sessionTimeId' => $sessionTimeId,
                'statusOptions' => ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'],
            ]
        ]);
    }

    /**
     * Store attendance record
     */
    public function store(TeacherJournalRequest $request)
    {
        $result = $this->service->saveAttendance($request);

        if ($result['success']) {
            return response()->json($result, 200);
        }

        return response()->json($result, 422);
    }

    /**
     * Show edit form for attendance
     */
    public function edit(string $id)
    {
        $result = $this->service->edit($id);

        if ($result['success']) {
            return response()->json($result, 200);
        }

        return response()->json(['success' => false, 'message' => 'Attendance not found'], 404);
    }

    /**
     * Update attendance record
     */
    public function update(TeacherJournalRequest $request, string $id)
    {
        $result = $this->service->update($request, $id);

        if ($result['success']) {
            return response()->json($result, 200);
        }

        return response()->json($result, 422);
    }

    /**
     * Delete attendance record
     */
    public function destroy(string $id)
    {
        $result = $this->service->destroy($id);

        if ($result['success']) {
            return response()->json($result, 200);
        }

        return response()->json($result, 422);
    }

    /**
     * Get students in a class (AJAX)
     */
    public function getStudentsBySchedule(Request $request)
    {
        $request->validate([
            'schedule_id' => 'required|exists:edu_journal_schedules,id'
        ]);

        $schedule = JournalSchedule::findOrFail($request->schedule_id);
        $students = $this->service->getStudentsByClass($schedule->class_id);

        return response()->json([
            'success' => true,
            'data' => $students
        ]);
    }

    /**
     * Get existing attendance for a schedule and date (AJAX)
     */
    public function getAttendance(Request $request)
    {
        $request->validate([
            'schedule_id' => 'required|exists:edu_journal_schedules,id',
            'date' => 'required|date'
        ]);

        $attendance = $this->service->getAttendanceByScheduleAndDate(
            $request->schedule_id,
            $request->date
        );

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance history for a schedule (AJAX)
     */
    public function getHistory(Request $request)
    {
        $request->validate([
            'schedule_id' => 'required|exists:edu_journal_schedules,id'
        ]);

        $history = $this->service->getAttendanceHistory(
            $request->schedule_id,
            $request->query('limit', 10)
        );

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }
}
