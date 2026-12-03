<?php

namespace App\Http\Controllers\Portal;

use App\DataTables\Portal\AlumniStoryDataTable;
use App\DataTables\Portal\SectionDataTable;
use App\DataTables\Portal\SocialMediaDataTable;
use App\Http\Controllers\Controller;
use App\Services\Portal\DisplayServices;
use Illuminate\Http\Request;

class DisplayController extends Controller
{
    protected $serviceDisplay;
    protected $viewDir = 'pages.portal.tampilan.';
    protected $route = 'portal.display';

    public function __construct()
    {
        $this->serviceDisplay = new DisplayServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SocialMediaDataTable $socialMediaDataTable, AlumniStoryDataTable $alumniStoryDataTable, SectionDataTable $sectionDataTable)
    {
        // Nama key di bawah dipakai langsung oleh view tampilan/index.blade.php
        $data['dataTableMedsos']             = $socialMediaDataTable->html();
        $data['portalCeritaAlumniDataTable'] = $alumniStoryDataTable->html();
        $data['homePageDataTable']           = $sectionDataTable->html();
        return view($this->viewDir . 'index', $data);
    }

    public function update(Request $request, $id)
    {
        return $this->serviceDisplay->update($request, $id);
    }
}
