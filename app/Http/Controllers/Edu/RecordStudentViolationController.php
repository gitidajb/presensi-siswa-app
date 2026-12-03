<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\RecordStudentViolationDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\StudentViolationRequest;
use App\Http\Requests\Edu\StudentViolationStatusRequest;
use App\Models\Edu\StudentCounselingMinute;
use App\Models\Edu\StudentViolation;
use App\Services\Edu\StudentCounselingMinuteServices;
use App\Services\Edu\StudentViolationServices;
use App\Models\Edu\ViolationCategory;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use Illuminate\Http\Request;

class RecordStudentViolationController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.record-student-violation.';
    protected $route = 'edu.record-student-violation';
    protected $title = 'Catatan Pelanggaran Siswa';

    public function __construct()
    {
        $this->service = new StudentViolationServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(RecordStudentViolationDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }

        $students = Student::leftJoin('core_persons as codes', function ($join) {
            $join->on('codes.referenceable_id', '=', 'std_students.id')
                ->where('codes.referenceable_type', '=', Student::class)
                ->whereNull('codes.deleted_at');
        })
        ->select(
            'std_students.*',               // Ambil semua kolom asli milik Student (termasuk id yang benar)
            'codes.id as person_id',        // Beri alias jika butuh id dari core_persons
            'codes.code as person_code'     // Ganti 'code' dengan nama kolom yang Anda butuhkan dari core_persons
        )
        ->whereNotIn('std_students.status', ['Lulus', 'Non Aktif'])
        ->get();
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['statuses'] = StudentViolation::STATUS_STYLES;
        $data['counts'] = StudentViolation::statusCountByAuth();
        // dd($data['counts']);
        $data['students'] = $students;

        $data['categories'] = ViolationCategory::where('is_active', true)->orderBy('name')->get();
        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['semesters'] = Semester::orderByDesc('id')->get();
        // Opsi filter daftar (kategori nonaktif tetap muncul karena catatan lama masih memakainya)
        $data['filterCategories'] = ViolationCategory::orderBy('name')->get();
        $data['classes'] = StdClass::orderBy('sort_order')->orderBy('name')->get();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentViolationRequest $request)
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
    public function update(StudentViolationRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Ubah status laporan (tinjau / approve / reject / bina / selesai).
     */
    public function changeStatus(StudentViolationStatusRequest $request, string $id)
    {
        return $this->service->changeStatus($request, $id);
    }

    /**
     * Berita acara pembinaan versi cetak.
     */
    public function minute(string $id)
    {
        $minute = StudentCounselingMinute::findOrFail($id);
        // isi dokumen dibaca dari snapshot; berita acara lama tanpa snapshot dibekukan di sini (sekali)
        $minute = (new StudentCounselingMinuteServices())->ensureSnapshot($minute);

        return view($this->viewDir . 'minute', ['m' => $minute]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
