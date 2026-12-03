<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\SessionTimeDataTable;
use App\Http\Requests\Edu\SessionTimeRequest;
use App\Http\Controllers\Controller;
use App\Services\Edu\SessionTimeService;

class SessionTimeController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.session_time.';
    protected $route = 'edu.session-time';
    protected $title = 'Jam Pelajaran';

    public function __construct()
    {
        $this->service = new SessionTimeService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SessionTimeDataTable $dataTable)
    {
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SessionTimeRequest $request)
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
    public function update(SessionTimeRequest $request, string $id)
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
