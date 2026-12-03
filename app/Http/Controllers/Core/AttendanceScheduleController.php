<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\AttendanceScheduleDataTable;
use App\Http\Requests\Core\AttendanceScheduleRequest;
use App\Services\Core\AttendanceScheduleServices;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Jadwal absensi: hanya lihat & edit (7 hari sudah tersedia, tidak ada tambah/hapus).
 */
class AttendanceScheduleController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.core.attendance_schedules.';
    protected $route = 'core.attendance-schedules';
    protected $title = 'Jadwal Presensi';

    public function __construct()
    {
        $this->service = new AttendanceScheduleServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AttendanceScheduleDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir . 'index', $data);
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
    public function update(AttendanceScheduleRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }
}