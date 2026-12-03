<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\RecordStudentAchievementDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\StudentAchievementRequest;
use App\Http\Requests\Edu\StudentAchievementStatusRequest;
use App\Models\Edu\AchievementCategory;
use App\Models\Edu\StudentAchievement;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Services\Edu\StudentAchievementServices;
use Illuminate\Http\Request;

class RecordStudentAchievementController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.record-student-achievement.';
    protected $route = 'edu.record-student-achievement';
    protected $title = 'Prestasi Siswa';

    public function __construct()
    {
        $this->service = new StudentAchievementServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(RecordStudentAchievementDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['statuses'] = StudentAchievement::STATUS_STYLES;
        $data['counts'] = StudentAchievement::statusCounts();
        $data['students'] = Student::orderBy('name')->get();
        $data['categories'] = AchievementCategory::where('is_active', true)->orderBy('name')->get();
        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['semesters'] = Semester::orderByDesc('id')->get();
        // Opsi filter daftar (kategori nonaktif tetap muncul karena catatan lama masih memakainya)
        $data['filterCategories'] = AchievementCategory::orderBy('name')->get();
        $data['classes'] = StdClass::orderBy('sort_order')->orderBy('name')->get();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentAchievementRequest $request)
    {
        return $this->service->store($request);
    }

    /**
     * Display the specified resource (detail).
     */
    public function show(string $id)
    {
        return $this->service->show($id);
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
    public function update(StudentAchievementRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Ubah status prestasi (tinjau / approve / reject / selesai).
     */
    public function changeStatus(StudentAchievementStatusRequest $request, string $id)
    {
        return $this->service->changeStatus($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
