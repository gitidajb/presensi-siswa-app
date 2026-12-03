<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\AttendanceAutomaticDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\AttendanceAutomaticRequest;
use App\Models\Std\StdClass;
use App\Services\Core\AttendanceAutomaticServices;
use Illuminate\Http\Request;

class AttendanceAutomaticController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.core.attendance-automatic.';
    protected $route = 'core.attendance-automatic';
    protected $title = 'Presensi Otomatis';

    public function __construct()
    {
        $this->service = new AttendanceAutomaticServices();
    }

    public function index(AttendanceAutomaticDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title']   = $this->title;
        $data['route']   = $this->route;
        $data['viewDir'] = $this->viewDir;
        // pilihan kelas untuk filter pencarian siswa (modal tambah / edit / detail)
        $data['classes'] = StdClass::orderBy('name')->get(['id', 'name']);
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(AttendanceAutomaticRequest $request)
    {
        return $this->service->store($request);
    }

    public function show(string $id)
    {
        return $this->service->show($id);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(AttendanceAutomaticRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }

    /** Tambah siswa ke daftar peserta. */
    public function storePerson(Request $request, string $id)
    {
        $request->validate([
            'student_ids'   => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:std_students,id'],
        ], [], ['student_ids' => 'siswa']);

        return $this->service->addStudents($request, $id);
    }

    /** Hapus satu siswa dari daftar peserta. */
    public function destroyPerson(string $id, string $studentId)
    {
        return $this->service->removeStudent($id, $studentId);
    }

    /** Sumber data select2 pilihan siswa. */
    public function students(Request $request)
    {
        return $this->service->searchStudents($request);
    }
}