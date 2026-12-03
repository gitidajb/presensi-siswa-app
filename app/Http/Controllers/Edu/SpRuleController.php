<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\SpRuleDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\SpRuleRequest;
use App\Services\Edu\SpRuleServices;
use Illuminate\Http\Request;

class SpRuleController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.sp-rule.';
    protected $route = 'edu.sp-rule';
    protected $title = 'Aturan SP';

    public function __construct()
    {
        $this->service = new SpRuleServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SpRuleDataTable $dataTable, Request $request)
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
    public function store(SpRuleRequest $request)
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
    public function update(SpRuleRequest $request, string $id)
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
