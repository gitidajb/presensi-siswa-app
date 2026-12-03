<?php

namespace App\Http\Controllers\Ppdb;

use App\DataTables\Ppdb\SettingDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\SettingRequest;
use App\Models\Ppdb\Setting;
use App\Services\Ppdb\SettingServices;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.ppdb.setting.';
    protected $route = 'ppdb.setting';
    protected $title = 'Pengaturan SPMB';

    public function __construct()
    {
        $this->service = new SettingServices();
    }

    public function index(SettingDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }

        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['hints'] = Setting::HINTS;

        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(SettingRequest $request)
    {
        return $this->service->store($request);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(SettingRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
