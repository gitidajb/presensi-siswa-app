<?php

namespace App\Http\Controllers\Std;

use App\Http\Controllers\Controller;
use App\Services\Std\PromotionServices;
use App\Services\Std\ClassesServices;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    protected $service;
    protected $serviceKelas;
    protected $viewDir = 'pages.std.promotion.';
    protected $route = 'std.student.promotion';
    protected $title = 'Kenaikan Kelas';

    public function __construct()
    {
        $this->service = new PromotionServices();
        $this->serviceKelas = new ClassesServices();
    }

    public function index()
    {
        $data['kelas'] = $this->serviceKelas->index();
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return view($this->viewDir.'index', $data);
    }

    public function students(Request $request)
    {
        // expects class_id
        return $this->service->studentsByClass($request->class_id);
    }

    public function promote(Request $request)
    {
        // expects student_ids (array) and target_class_id
        return $this->service->promote($request);
    }
}
