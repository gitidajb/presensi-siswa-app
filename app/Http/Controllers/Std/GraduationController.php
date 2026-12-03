<?php

namespace App\Http\Controllers\Std;

use App\DataTables\Std\GraduatedStudentDataTable;
use App\Http\Controllers\Controller;
use App\Services\Std\GraduationServices;
use App\Services\Std\ClassesServices;
use Illuminate\Http\Request;

class GraduationController extends Controller
{
    protected $service;
    protected $serviceKelas;
    protected $viewDir = 'pages.std.graduation.';
    protected $route = 'std.student.graduation';
    protected $title = 'Kelulusan';

    public function __construct()
    {
        $this->service = new GraduationServices();
        $this->serviceKelas = new ClassesServices();
    }

    public function index(GraduatedStudentDataTable $dataTable)
    {
        $data['kelas'] = $this->serviceKelas->index();
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;

        // daftar siswa berstatus Lulus (request AJAX datatable dilayani render())
        return $dataTable->render($this->viewDir.'index', $data);
    }

    public function students(Request $request)
    {
        // expects class_id
        return $this->service->studentsByClass($request->class_id);
    }

    public function graduate(Request $request)
    {
        // expects student_ids (array)
        return $this->service->graduate($request);
    }

    /**
     * Detail siswa lulus + seluruh histori pelanggaran & prestasi (JSON untuk modal).
     */
    public function detail(string $id)
    {
        return $this->service->detail($id);
    }
}
