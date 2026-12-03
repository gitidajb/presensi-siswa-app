<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\SpecialScheduleDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\SpecialScheduleRequest;
use App\Services\Core\SpecialScheduleServices;
use Illuminate\Http\Request;

/**
 * Jadwal khusus (mis. ujian). Berada di bawah menu "Jadwal Presensi" (permission sama):
 * nama route sengaja memakai segmen edit / update / remove supaya terpetakan ke aksi edit.
 */
class SpecialScheduleController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.core.special-schedules.';
    protected $route = 'core.special-schedules';
    protected $title = 'Jadwal Khusus';

    public function __construct()
    {
        $this->service = new SpecialScheduleServices();
    }

    public function index(SpecialScheduleDataTable $dataTable, Request $request)
    {
        $data['title']   = $this->title;
        $data['route']   = $this->route;
        $data['viewDir'] = $this->viewDir;

        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /** Halaman form tambah (tanpa id) / ubah (dengan id). */
    public function form($id = null)
    {
        return view($this->viewDir . 'form', [
            'title'    => $this->title,
            'route'    => $this->route,
            'viewDir'  => $this->viewDir,
            'schedule' => $id ? $this->service->find($id) : null,
            'classes'  => $this->service->classOptions(),
        ]);
    }

    public function save(SpecialScheduleRequest $request, $id = null)
    {
        return $this->service->save($request, $id);
    }

    public function remove($id)
    {
        return $this->service->destroy($id);
    }
}
