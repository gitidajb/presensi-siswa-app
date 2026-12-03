<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\CardTemplateDataTable;
use App\Http\Controllers\Controller;
use App\Models\Core\CardTemplate;
use App\Services\Core\CardTemplateService;
use Illuminate\Http\Request;

class CardTemplateController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.core.card_template.';
    protected $title = 'Desain Kartu';

    public function __construct()
    {
        $this->service = new CardTemplateService();
    }

    /**
     * Display a listing of templates
     */
    public function index(CardTemplateDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        
        $data['title'] = $this->title;
        return $dataTable->render($this->viewDir.'index', $data);
    }

    /**
     * Store a newly created template
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        return $this->service->store($request);
    }

    /**
     * Show the form for editing the specified template
     */
    public function edit($id)
    {
        $template = $this->service->show($id);
        
        if (!$template) {
            abort(404);
        }

        $data['template'] = $template;
        $data['title'] = $this->title;
        $data['fonts'] = $this->service->fonts();

        return view($this->viewDir.'editor', $data);
    }

    /**
     * Update the specified template
     */
    public function update(Request $request, $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Delete the specified template
     */
    public function destroy($id)
    {
        return $this->service->destroy($id);
    }

    function preview($id)
    {
        $template = $this->service->preview($id);
        // dd($template);
        if (!$template) {
            abort(404);
        }
        if ($template) {
            return redirect()->to($template['data']['path']);
        }
    }


    /**
     * Set template as active
     */
    public function setActive($id)
    {
        return $this->service->setActive($id);
    }

    // uploadFont
    public function uploadFont(Request $request)
    {
        $validated = $request->validate([
            'font' => 'required|file|extensions:ttf,otf,woff,woff2|max:2048'
        ]);

        return $this->service->uploadFont($request);
    }
}
