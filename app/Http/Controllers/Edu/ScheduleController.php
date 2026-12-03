<?php

namespace App\Http\Controllers\Edu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\ScheduleRequest;
use App\Services\Edu\ScheduleService;
use App\Models\Edu\SessionTime;
use App\Models\Edu\Subject;
use App\Models\Core\Division;
use App\Models\Core\Role;
use App\Models\Edu\Personnel;
use App\Models\Std\StdClass;
use Mpdf\Tag\P;

class ScheduleController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.schedule.';
    protected $route = 'edu.schedule';
    protected $title = 'Jadwal Pelajaran';

    public function __construct()
    {
        $this->service = new ScheduleService();
    }

    /**
     * Display schedule in Kanban view
     */
    public function index()
    {
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        
        // Get session times sort_ordered by time_period
        $data['sessionTimes'] = SessionTime::orderBy('time_period', 'asc')->get();
        
        // // Get subjects for form
        $data['subjects'] = Subject::where('is_active', true)->get();
        
        // // Get divisions for form
        $data['personnels'] = Personnel::where('is_active', true)->get();
        $data['classes'] = StdClass::orderBy('sort_order', 'asc')->where('is_active', true)->get();

        // Days of week
        // $data['daysOfWeek'] = [
        //     'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
        // ];
        
        // Get all schedules
        $data['schedules'] = $this->service->getSchedulesByWeek();
        // return $data['schedules'];
        // return $data['sessionTimes'];
        // return $data['daySchedules'];
        return view($this->viewDir . 'index', $data);
    }

    /**
     * Store schedule
     */
    public function store(ScheduleRequest $request)
    {
        return $this->service->store($request);
    }

    /**
     * Get schedule details for editing
     */
    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    /**
     * Update schedule
     */
    public function update(ScheduleRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Delete schedule
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }

    /**
     * Get schedules by day
     */
    public function getByDay($dayOfWeek)
    {
        return $this->service->getByDay($dayOfWeek);
    }
}
