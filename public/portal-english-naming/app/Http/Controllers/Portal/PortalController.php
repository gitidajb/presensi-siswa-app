<?php

namespace App\Http\Controllers\Portal;

use App\Services\Portal\AlumniStoryServices;
use App\Services\Portal\MenuServices;
use App\Services\Portal\NewsServices;
use App\Services\Portal\SectionServices;
use Illuminate\Routing\Controller;

class PortalController extends Controller
{
    protected   $serviceMenu;
    protected   $serviceSection;
    protected   $serviceNews;
    protected   $serviceAlumniStory;

    public function __construct()
    {
        $this->serviceMenu         = new MenuServices();
        $this->serviceNews         = new NewsServices();
        $this->serviceAlumniStory  = new AlumniStoryServices();
        $this->serviceSection      = new SectionServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function portal($slug=null)
    {   
        if (request()->isMethod('post')) {
            $this->serviceNews->comment(request(), request()->berita_id);
            return redirect()->back()->with('success', 'Success.');
        }

        if (request()->segment(1) == 'news') {
            $data['news'] = $this->serviceNews->all();
            return view("pages.portal.fronts.news", $data);
        }

        $menu = $this->serviceMenu->findByName($slug);
        if ($menu) {
            $data['menu']   = $menu;
            $data['berita'] = $this->serviceNews->findByMenu($menu->id);
            return view("pages.portal.fronts.list", $data);
        }

        $berita = $this->serviceNews->findBySlug($slug);
        if ($berita) {
            $data['berita'] = $berita;
            $data['news']   = $this->serviceNews->last($berita,3);
            $data['related']   = $this->serviceNews->related($berita, 3);
            return view("pages.portal.fronts.view", $data);
        }

        if ($slug) {
            if (!$berita && !$menu) {
                return view("pages.portal.fronts.404");
            }
        }

        $data['cerita'] = $this->serviceAlumniStory->index();
        $data['carousel'] = $this->serviceNews->findByCarousel();
        $data['news']   = $this->serviceNews->news();
        $data['section'] = $this->serviceSection->index();
        // return $data['section'];
        return view("pages.portal.fronts.index", $data);
    }

}
