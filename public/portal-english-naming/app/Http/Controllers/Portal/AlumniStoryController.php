<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\AlumniStoryDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\AlumniStoryRequest;
use App\Services\Portal\AlumniStoryServices;

class AlumniStoryController extends Controller
{
    protected $serviceAlumniStory;
    protected $viewDir = 'pages.portal.tampilan.';
    protected $route = 'portal.display.alumni-story';

    public function __construct()
    {
        $this->serviceAlumniStory = new AlumniStoryServices();
    }

    public function index(AlumniStoryDataTable $dataTable)
    {
        return $dataTable->render($this->viewDir . 'index');
    }

    public function store(AlumniStoryRequest $request)
    {
        return $this->serviceAlumniStory->store($request);
    }

    public function edit($id)
    {
        return $this->serviceAlumniStory->edit($id);
    }

    public function update(AlumniStoryRequest $request, $id)
    {
        return $this->serviceAlumniStory->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->serviceAlumniStory->destroy($id);
    }
}
