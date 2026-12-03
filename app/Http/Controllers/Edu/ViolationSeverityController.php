<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\ViolationSeverityDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\ViolationSeverityRequest;
use App\Services\Edu\ViolationSeverityServices;
use Illuminate\Http\Request;

class ViolationSeverityController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.violation-severity.';
    protected $route = 'edu.violation-severity';
    protected $title = 'Tingkat Pelanggaran';

    public function __construct()
    {
        $this->service = new ViolationSeverityServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(ViolationSeverityDataTable $dataTable, Request $request)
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
     * Store a newly created resource in storage.
     */
    public function store(ViolationSeverityRequest $request)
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
    public function update(ViolationSeverityRequest $request, string $id)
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
