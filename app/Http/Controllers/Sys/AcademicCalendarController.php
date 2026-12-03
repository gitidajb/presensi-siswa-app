<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\AcademicCalendarDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sys\AcademicCalendarRequest;
use App\Models\Std\StdClass;
use App\Services\Sys\AcademicCalendarServices;
use Illuminate\Http\Request;

class AcademicCalendarController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.academic-calendar.';
    protected $route = 'sys.academic-calendar';
    protected $title = 'Kalender Akademik';

    public function __construct()
    {
        $this->service = new AcademicCalendarServices();
    }

    public function index(AcademicCalendarDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title']   = $this->title;
        $data['route']   = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['classes'] = StdClass::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']);
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(AcademicCalendarRequest $request)
    {
        return $this->service->store($request);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(AcademicCalendarRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
