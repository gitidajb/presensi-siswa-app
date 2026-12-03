<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\TagDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\TagRequest;
use App\Services\Portal\TagServices;
use Illuminate\Http\Request;

class TagController extends Controller
{
    protected $serviceTag;
    protected $viewDir = 'pages.portal.tags.';
    protected $route = 'portal.tag';

    public function __construct()
    {
        $this->serviceTag = new TagServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(TagDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->serviceTag->index();
        }
        return $dataTable->render($this->viewDir . 'index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->serviceTag->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TagRequest $request, string $id)
    {
        return $this->serviceTag->update($request, $id);
    }

    public function store(TagRequest $request)
    {
        return $this->serviceTag->store($request);
    }

    public function destroy(string $id)
    {
        return $this->serviceTag->destroy($id);
    }
}
