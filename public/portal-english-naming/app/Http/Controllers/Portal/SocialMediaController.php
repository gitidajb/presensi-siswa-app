<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\SocialMediaDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SocialMediaRequest;
use App\Services\Portal\SocialMediaServices;

class SocialMediaController extends Controller
{
    protected $serviceSocialMedia;
    protected $viewDir = 'pages.portal.tampilan.';
    protected $route = 'portal.display.social-media';

    public function __construct()
    {
        $this->serviceSocialMedia = new SocialMediaServices();
    }

    public function index(SocialMediaDataTable $dataTable)
    {
        return $dataTable->render($this->viewDir . 'index');
    }

    public function store(SocialMediaRequest $request)
    {
        return $this->serviceSocialMedia->store($request);
    }

    public function edit($id)
    {
        return $this->serviceSocialMedia->edit($id);
    }

    public function update(SocialMediaRequest $request, $id)
    {
        return $this->serviceSocialMedia->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->serviceSocialMedia->destroy($id);
    }
}
