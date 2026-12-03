<?php

namespace App\Http\Controllers\Std;

use App\DataTables\Std\ClassesDataTable;
use App\Http\Requests\Std\ClassesRequest;
use App\Models\Edu\Personnel;
use App\Services\Std\ClassesServices;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ClassesController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.std.classes.';
    protected $route = 'std.classes';
    protected $title = 'Kelas';

    public function __construct()
    {
        $this->service = new ClassesServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(ClassesDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        // pilihan wali kelas dari edu_personnels (yang nonaktif tetap ikut agar data lama tidak hilang saat diedit)
        $data['personnels'] = Personnel::orderBy('name')->get(['id', 'nip', 'name', 'status']);
        $data['activeYear'] = \App\Models\Sys\AcademicYear::where('status', 'Active')->orderByDesc('id')->first();
        return $dataTable->render($this->viewDir.'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ClassesRequest $request)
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
    public function update(ClassesRequest $request, string $id)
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