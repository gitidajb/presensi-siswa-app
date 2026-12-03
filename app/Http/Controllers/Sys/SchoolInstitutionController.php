<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\SchoolInstitutionDataTable;
use App\Http\Requests\Sys\SchoolInstitutionRequest;
use App\Services\Sys\SchoolLevelServices;
use App\Services\Sys\SchoolInstitutionServices;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SchoolInstitutionController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.school_institution.';
    protected $route = 'sys.school_institution.';
    protected $title = 'Lembaga';
    protected $schoolLevels;

    public function __construct()
    {
        $this->service = new SchoolInstitutionServices();
        $this->schoolLevels = new SchoolLevelServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SchoolInstitutionDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['schoolLevels'] = $this->schoolLevels->index();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SchoolInstitutionRequest $request)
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
    public function update(SchoolInstitutionRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Display the specified resource.
     */
    public function display(Request $request, string $id)
    {
        return $this->service->display($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}