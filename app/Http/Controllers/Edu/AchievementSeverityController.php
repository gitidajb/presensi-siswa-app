<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\AchievementSeverityDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\AchievementSeverityRequest;
use App\Services\Edu\AchievementSeverityServices;
use Illuminate\Http\Request;

class AchievementSeverityController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.achievement-severity.';
    protected $route = 'edu.achievement-severity';
    protected $title = 'Tingkat Prestasi';

    public function __construct()
    {
        $this->service = new AchievementSeverityServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AchievementSeverityDataTable $dataTable, Request $request)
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
    public function store(AchievementSeverityRequest $request)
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
    public function update(AchievementSeverityRequest $request, string $id)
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
