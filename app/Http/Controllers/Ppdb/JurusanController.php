<?php

namespace App\Http\Controllers\Ppdb;

use App\DataTables\Ppdb\JurusanDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\JurusanRequest;
use App\Services\Ppdb\JurusanServices;
use Illuminate\Http\Request;

class JurusanController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.ppdb.jurusan.';
    protected $route = 'ppdb.jurusan';
    protected $title = 'Jurusan';

    public function __construct()
    {
        $this->service = new JurusanServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(JurusanDataTable $dataTable, Request $request)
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
    public function store(JurusanRequest $request)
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
    public function update(JurusanRequest $request, string $id)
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
