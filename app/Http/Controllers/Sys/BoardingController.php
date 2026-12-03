<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Sys\BoardingDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sys\BoardingRequest;
use App\Models\Sys\Boarding;
use App\Services\Sys\BoardingServices;
use Illuminate\Http\Request;

class BoardingController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.sys.boarding.';
    protected $route = 'sys.boarding';
    protected $title = 'Asrama';

    public function __construct()
    {
        $this->service = new BoardingServices();
    }

    public function index(BoardingDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title']   = $this->title;
        $data['route']   = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['types']   = Boarding::TYPES;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(BoardingRequest $request)
    {
        return $this->service->store($request);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(BoardingRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
