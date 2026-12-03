<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\SubjectDataTable;
use App\Http\Requests\Edu\SubjectRequest;
use App\Http\Controllers\Controller;
use App\Services\Edu\SubjectService;

class SubjectController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.subject.';
    protected $route = 'edu.subject';
    protected $title = 'Mata Pelajaran';

    public function __construct()
    {
        $this->service = new SubjectService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SubjectDataTable $dataTable)
    {
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SubjectRequest $request)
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
    public function update(SubjectRequest $request, string $id)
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
