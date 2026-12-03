<?php

namespace App\Http\Controllers\Ppdb;

use App\DataTables\Ppdb\RegistrationScheduleDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\RegistrationScheduleRequest;
use App\Models\Ppdb\RegistrationSchedule;
use App\Services\Ppdb\RegistrationScheduleServices;
use Illuminate\Http\Request;

class RegistrationScheduleController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.ppdb.registration-schedule.';
    protected $route = 'ppdb.registration-schedule';
    protected $title = 'Jadwal Pendaftaran';

    public function __construct()
    {
        $this->service = new RegistrationScheduleServices();
    }

    public function index(RegistrationScheduleDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['statuses'] = RegistrationSchedule::STATUSES;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(RegistrationScheduleRequest $request)
    {
        return $this->service->store($request);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(RegistrationScheduleRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
