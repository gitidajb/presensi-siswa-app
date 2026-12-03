<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\RolesDataTable;
use App\Http\Requests\RolesRequest;
use App\Services\RolesServices;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;


class RolesController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.roles.';
    protected $route = 'sys.roles';
    protected $title = 'Roles';
    protected $schoolLevels;

    public function __construct()
    {
        $this->service = new RolesServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(RolesDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir.'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RolesRequest $request)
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
    public function update(RolesRequest $request, string $id)
    {
        return $this->service->update($request ,$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }

}
