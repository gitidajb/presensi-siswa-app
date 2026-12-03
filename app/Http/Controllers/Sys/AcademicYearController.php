<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\AcademicYearDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sys\AcademicYearRequest;
use App\Services\Sys\AcademicYearServices;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.academic-year.';
    protected $route = 'sys.academic-year';
    protected $title = 'Tahun Akademik';

    public function __construct()
    {
        $this->service = new AcademicYearServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AcademicYearDataTable $dataTable, Request $request)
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
    public function store(AcademicYearRequest $request)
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
    public function update(AcademicYearRequest $request, string $id)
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
