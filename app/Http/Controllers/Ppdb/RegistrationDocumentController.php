<?php

namespace App\Http\Controllers\Ppdb;

use App\DataTables\Ppdb\RegistrationDocumentDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\RegistrationDocumentRequest;
use App\Models\Ppdb\RegistrationDocument;
use App\Services\Ppdb\RegistrationDocumentServices;
use Illuminate\Http\Request;

class RegistrationDocumentController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.ppdb.registration-document.';
    protected $route = 'ppdb.registration-document';
    protected $title = 'Dokumen Pendaftaran';

    public function __construct()
    {
        $this->service = new RegistrationDocumentServices();
    }

    public function index(RegistrationDocumentDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['types'] = RegistrationDocument::TYPES;
        $data['extensions'] = RegistrationDocument::EXTENSIONS;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    public function store(RegistrationDocumentRequest $request)
    {
        return $this->service->store($request);
    }

    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    public function update(RegistrationDocumentRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
