<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\StudentCounselingMinuteDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\StudentCounselingMinuteRequest;
use App\Services\Edu\StudentCounselingMinuteServices;
use App\Models\Edu\StudentCounselingMinute;
use App\Models\Edu\StudentViolation;
use App\Models\Edu\ViolationCategory;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Support\SnapshotQuery;
use Illuminate\Http\Request;

class StudentCounselingMinuteController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.student-counseling-minute.';
    protected $route = 'edu.student-counseling-minute';
    protected $title = 'Berita Acara Pembinaan';

    public function __construct()
    {
        $this->service = new StudentCounselingMinuteServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(StudentCounselingMinuteDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['students'] = Student::orderBy('name')->get();
        $data['violations'] = StudentViolation::with(['student','category'])->orderByDesc('occurred_at')->get();
        // Opsi filter: tahun ajaran, semester, jenis pelanggaran (kategori); kelas diambil dari snapshot berita acara
        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['semesters'] = Semester::orderByDesc('id')->get();
        $data['categories'] = ViolationCategory::orderBy('name')->get();
        $data['classes'] = SnapshotQuery::options(StudentCounselingMinute::query(), 'edu_student_counseling_minutes.snapshot', 'student.class');
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentCounselingMinuteRequest $request)
    {
        return $this->service->store($request);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StudentCounselingMinuteRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
