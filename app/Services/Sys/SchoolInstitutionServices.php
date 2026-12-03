<?php

namespace App\Services\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Core\AttendanceSchedule;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Support\Facades\DB;

class SchoolInstitutionServices
{
    use ResponderHelper;

    protected $schoolInstitution;
    protected $attendanceSchedule;

    public function __construct()
    {
        $this->schoolInstitution = new SchoolInstitution();
        $this->attendanceSchedule = new AttendanceSchedule();
    }

    public function index()
    {
        return $this->schoolInstitution->all();
    }

    public function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->schoolInstitution->rawPayloadInsert($request);
            $insert = $this->schoolInstitution->create($payload);

            $institutionId = $insert->id;
            foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day) {
                $data = [
                    'school_institution_id' => $institutionId,
                    'day_of_week' => $day,
                    'start_time' => '07:00:00',
                    'end_time' => '12:00:00',
                    'is_active' => true,
                ];
                $this->attendanceSchedule->create($data);
            }

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function edit($id)
    {
        return $this->schoolInstitution->find($id);
    }

    public function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find = $this->schoolInstitution->find($id);
            $payload = $this->schoolInstitution->rawPayloadUpdate($request, $find);
            $find->update($payload);

            DB::commit();
            session(['school_institution' => $find]);

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function display($request, $id)
    {
        try {
            DB::beginTransaction();

            $find = $this->schoolInstitution->find($id);
            $payload = [];

            if ($request->hasFile('logo')) {
                $file = $request->file('logo');
                $path = $file->store('school_institution/logo', 'public');
                $payload['logo'] = $path;
            }

            if ($request->filled('background')) {
                $payload['background'] = $request->background;
            }

            if ($request->filled('text_color')) {
                $payload['text_color'] = $request->text_color;
            }

            $find->update($payload);
            DB::commit();

            session(['school_institution' => $find]);

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $find = $this->schoolInstitution->find($id);
            $find->users()->delete();
            $find->schoolLevel()->delete();
            $find->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Deleted successfully.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
}
