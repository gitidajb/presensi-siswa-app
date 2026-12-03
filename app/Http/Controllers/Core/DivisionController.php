<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\RoleDataTable;
use App\Http\Requests\Core\RoleRequest;
use App\Http\Controllers\Controller;
use App\Services\Core\RoleService;
use App\Services\Core\ScheduleTypeServices;

class DivisionController extends Controller
{
    protected $service;
    protected $serviceSchedulesType;
    protected $viewDir = 'pages.core.division.';
    protected $route = 'core.division';
    protected $title = 'Divisi';

    public function __construct(RoleService $service)
    {
        $this->service = $service;
        $this->serviceSchedulesType = new ScheduleTypeServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(RoleDataTable $dataTable)
    {
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['schedules_types'] = $this->serviceSchedulesType->index();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleRequest $request)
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
    public function update(RoleRequest $request, string $id)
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

    /**
     * Get datatable data
     */
    public function datatable()
    {
        return $this->service->datatable();
    }
}
