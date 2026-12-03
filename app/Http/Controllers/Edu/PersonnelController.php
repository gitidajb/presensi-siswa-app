<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\PersonnelDataTable;
use App\Http\Requests\Edu\PersonnelRequest;
use App\Http\Controllers\Controller;
use App\Services\Core\RoleService;
use App\Services\Edu\PersonnelService;
use App\Services\Edu\SubjectService;
use App\Support\Rbac;
use Illuminate\Http\Request;


class PersonnelController extends Controller
{
    protected $service;
    protected $divisions;
    protected $subjects;
    protected $viewDir = 'pages.edu.personnel.';
    protected $route = 'edu.teachers-and-staff';
    protected $title = 'Guru & Staff';

    public function __construct()
    {
        $this->service = new PersonnelService();
        $this->divisions = new RoleService();
        $this->subjects = new SubjectService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(PersonnelDataTable $dataTable)
    {
        if (request()->has('param') && request()->has('value')) {
            return $this->service->ajax(request());
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['divisions'] = $this->divisions->all();
        $data['subjects'] = $this->subjects->all();
        $data['canManageAccount'] = Rbac::can('edit', 'sys.users');
        $data['accountRoles'] = $data['canManageAccount'] ? $this->service->accountRoles() : collect();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PersonnelRequest $request)
    {
        return $this->service->store($request);
    }

    /**
     * Preview hak akses sebuah role (untuk form akun).
     */
    public function rolePermissions(string $roleId)
    {
        abort_unless(Rbac::can('edit', 'sys.users'), 403);

        return response()->json($this->service->rolePermissions($roleId));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function show(string $id)
    {
        return $this->service->show($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PersonnelRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * 
     */ 
    public function updateCode(Request $request, string $id)
    {
        return $this->service->updateCode($request ,$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}