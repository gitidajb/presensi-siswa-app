<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\SemesterDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sys\SemesterRequest;
use App\Services\Sys\SemesterServices;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.semester.';
    protected $route = 'sys.semester';
    protected $title = 'Semester';

    public function __construct()
    {
        $this->service = new SemesterServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SemesterDataTable $dataTable, Request $request)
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
    public function store(SemesterRequest $request)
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
    public function update(SemesterRequest $request, string $id)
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
