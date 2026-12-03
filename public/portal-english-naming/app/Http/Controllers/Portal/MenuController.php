<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\MenuDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\MenuRequest;
use App\Services\Portal\MenuServices;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    protected $serviceMenu;
    protected $viewDir = 'pages.portal.menu.';
    protected $route = 'portal.menu';

    public function __construct()
    {
        $this->serviceMenu = new MenuServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(MenuDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->serviceMenu->index();
        }
        $data['menus'] = $this->serviceMenu->index();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->serviceMenu->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MenuRequest $request, string $id)
    {
        return $this->serviceMenu->update($request, $id);
    }

    public function store(MenuRequest $request)
    {
        return $this->serviceMenu->store($request);
    }

    public function destroy(string $id)
    {
        return $this->serviceMenu->destroy($id);
    }
}
