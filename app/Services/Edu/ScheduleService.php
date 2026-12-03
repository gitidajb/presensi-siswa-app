<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\JournalSchedule;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new JournalSchedule();
    }

    /**
     * Get all session times with their classes
     */
    public function getSchedulesByDayAndSessionAndClass()
    {
        $daysOfWeek = [
            0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu', 6 => 'Minggu'
        ];

        $sessionTimes = \App\Models\Edu\SessionTime::orderBy('time_period', 'asc')->get();
        $classes = \App\Models\Std\StdClass::where('is_active', true)->orderBy('sort', 'asc')->get();
        

        $schedules = $this->model
            ->with(['subject', 'startSessionTime', 'endSessionTime', 'personnel'])
            // ->where('start_session_time_id', $session->id)
            // ->where('class_id', $class->id)
            // ->where('day_of_week', $key)
            ->where('is_active', true)
            ->get();


        $schedulesBySessionAndClass = [];
        
        foreach ($daysOfWeek as $key => $value) {
            foreach ($sessionTimes as $session) {
                foreach ($classes as $class) {
                    $schedule = $schedules->where('start_session_time_id', $session->id)
                        ->where('class_id', $class->id)
                        ->where('day_of_week', $key)
                        ->first();
                    $schedulesBySessionAndClass[$key][$session->id][$class->id] = [
                        'day_of_week' => $value,
                        'session'  => $session,
                        'class'    => $class,
                        'schedule' => $schedule,
                    ];
                    // $schedulesBySessionAndClass[$session->id][$class->id] = $schedule;
                }
            }
        }
        
        return $schedulesBySessionAndClass;
    }

    /**
     * Get schedules by specific day
     */
    public function getByDay($dayOfWeek)
    {
        return $this->model
            ->with(['subject', 'startSessionTime', 'endSessionTime', 'personnel'])
            ->where('school_institution_id', session('lembaga')->id ?? 1)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->orderBy('start_session_time_id', 'asc')
            ->get();
    }

    /**
     * Get schedules for weekly view (by session times and classes)
     */
    public function getSchedulesByWeek()
    {
        return $this->getSchedulesByDayAndSessionAndClass();
    }

    /**
     * Store schedule
     */
    public function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);

            $insert = $this->model->create($payload);
            
            DB::commit();
            return $this->responseSuccess(200, 'Jadwal pelajaran berhasil ditambahkan', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Get schedule for editing
     */
    public function edit($id)
    {
        try {
            return $this->model->with(['subject', 'startSessionTime', 'endSessionTime', 'personnel'])->findOrFail($id);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 404);
        }
    }

    /**
     * Update schedule
     */
    public function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $schedule = $this->model->findOrFail($id);
            $data = $request->validated();
            $data['updated_by'] = auth()->check() ? auth()->user()->id : 1;

            $schedule->update($data);

            DB::commit();
            return $this->responseSuccess(200, 'Jadwal pelajaran berhasil diperbarui', $schedule);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Delete schedule
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $schedule = $this->model->findOrFail($id);
            $schedule->deleted_by = auth()->check() ? auth()->user()->id : 1;
            $schedule->save();
            $schedule->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Jadwal pelajaran berhasil dihapus', $schedule);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
}
