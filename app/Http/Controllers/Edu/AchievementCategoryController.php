<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\AchievementCategoryDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\AchievementCategoryRequest;
use App\Services\Edu\AchievementCategoryServices;
use App\Models\Edu\AchievementSeverity;
use Illuminate\Http\Request;

class AchievementCategoryController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.achievement-category.';
    protected $route = 'edu.achievement-category';
    protected $title = 'Kategori Prestasi';

    public function __construct()
    {
        $this->service = new AchievementCategoryServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AchievementCategoryDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['severities'] = AchievementSeverity::where('is_active', true)->orderBy('name')->get();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AchievementCategoryRequest $request)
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
    public function update(AchievementCategoryRequest $request, string $id)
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
