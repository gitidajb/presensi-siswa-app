<?php

namespace App\Services\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Sys\AcademicCalendar;
use Illuminate\Support\Facades\DB;

class AcademicCalendarServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new AcademicCalendar();
    }

    function index()
    {
        return $this->model->with('classes')->get();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);
            $insert  = $this->model->create($payload);
            $insert->classes()->sync($request->input('class_ids', []));

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        $find = $this->model->with('classes:id,name')->findOrFail($id);
        $find->setAttribute('class_ids', $find->classes->pluck('id')->values());

        return $find;
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find    = $this->model->findOrFail($id);
            $payload = $this->model->rawPayloadUpdate($request, $find);

            $find->update($payload);
            $find->classes()->sync($request->input('class_ids', []));

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        try {
            $find = $this->model->findOrFail($id);
            $find->delete();

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 400);
        }
    }
}
