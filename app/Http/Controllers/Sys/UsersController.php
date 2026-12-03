<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\UsersDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\UsersRequest;
use App\Models\Edu\Personnel;
use App\Models\Sys\Role;
use App\Services\UsersServices;
use App\Support\Rbac;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.users.';
    protected $route = 'sys.users';
    protected $title = 'Users';

    public function __construct()
    {
        $this->service = new UsersServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(UsersDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }

        $roles = Role::query()->orderBy('id');
        if (!Rbac::isSuper($request->user())) {
            $roles->where('is_main', '!=', 1);   // non-admin tidak boleh memberi role utama
        }

        $data['title']      = $this->title;
        $data['route']      = $this->route;
        $data['viewDir']    = $this->viewDir;
        $data['roles']      = $roles->get(['id', 'name']);
        $data['personnels'] = Personnel::query()->orderBy('name')->get(['id', 'name']);

        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UsersRequest $request)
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
    public function update(UsersRequest $request, string $id)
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
