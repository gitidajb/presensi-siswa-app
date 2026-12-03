<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\NewsDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\NewsRequest;
use App\Services\Portal\MenuServices;
use App\Services\Portal\NewsServices;
use App\Services\Portal\TagServices;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    protected $serviceNews;
    protected $serviceMenu;
    protected $serviceTag;
    protected $viewDir = 'pages.portal.berita.';
    protected $route = 'portal.news';

    public function __construct()
    {
        $this->serviceNews = new NewsServices();
        $this->serviceMenu = new MenuServices();
        $this->serviceTag = new TagServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(NewsDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->serviceNews->index();
        }
        $data['menus'] = $this->serviceMenu->index();
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['menus'] = $this->serviceMenu->index();
        $data['tags'] = $this->serviceTag->index();
        return view($this->viewDir . 'create', $data);
    }

    public function preview(Request $request, $id)
    {
        if ($request->isMethod('post')) {
            $this->serviceNews->comment($request, $id);
            return redirect()->back()->with('success', 'Success.');
        }
        $data['data'] = $this->serviceNews->edit($id);
        return view($this->viewDir . 'preview', $data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data['data'] = $this->serviceNews->edit($id);
        $data['menus'] = $this->serviceMenu->index();
        $data['tags'] = $this->serviceTag->index();
        return view($this->viewDir . 'edit', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(NewsRequest $request, string $id)
    {
        return $this->serviceNews->update($request, $id);
    }

    public function store(NewsRequest $request)
    {
        return $this->serviceNews->store($request);
    }

    public function destroy(string $id)
    {
        return $this->serviceNews->destroy($id);
    }
}
