<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\SectionDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SectionRequest;
use App\Services\Portal\MenuServices;
use App\Services\Portal\SectionServices;

class SectionController extends Controller
{
    protected $serviceSection;
    protected $serviceMenu;
    protected $viewDir = 'pages.portal.tampilan.';
    protected $route = 'portal.display.section';

    public function __construct()
    {
        $this->serviceSection = new SectionServices();
        $this->serviceMenu = new MenuServices();
    }

    public function index(SectionDataTable $dataTable)
    {
        return $dataTable->render($this->viewDir . 'index');
    }

    public function menu()
    {
        return $this->serviceMenu->getAll();
    }

    public function store(SectionRequest $request)
    {
        return $this->serviceSection->store($request);
    }

    public function edit($id)
    {
        return $this->serviceSection->edit($id);
    }

    public function update(SectionRequest $request, $id)
    {
        return $this->serviceSection->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->serviceSection->destroy($id);
    }
}
