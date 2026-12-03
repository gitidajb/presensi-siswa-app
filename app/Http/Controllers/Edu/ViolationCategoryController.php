<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\ViolationCategoryDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\ViolationCategoryRequest;
use App\Services\Edu\ViolationCategoryServices;
use App\Models\Edu\ViolationSeverity;
use Illuminate\Http\Request;

class ViolationCategoryController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.violation-category.';
    protected $route = 'edu.violation-category';
    protected $title = 'Kategori Pelanggaran';

    public function __construct()
    {
        $this->service = new ViolationCategoryServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(ViolationCategoryDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['severities'] = ViolationSeverity::where('is_active', true)->orderBy('name')->get();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ViolationCategoryRequest $request)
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
    public function update(ViolationCategoryRequest $request, string $id)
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
