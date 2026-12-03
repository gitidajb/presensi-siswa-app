<?php

namespace App\Services\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Sys\AcademicYear;
use Illuminate\Support\Facades\DB;

class AcademicYearServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new AcademicYear();
    }

    function index()
    {
        return $this->model->all();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Hanya satu tahun ajaran yang boleh aktif
            if ($request->status) {
                $this->deactivateOthers();
            }

            // Payload insert
            $payload = $this->model->rawPayloadInsert($request);
            // insert
            $insert = $this->model->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->model->find($id);
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);

            if ($request->status) {
                $this->deactivateOthers($find->id);
            }

            // Payload update
            $payload = $this->model->rawPayloadUpdate($request, $find);

            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        $find = $this->model->find($id);

        if ($find->status === 'Active') {
            return $this->responseFailed('Tahun ajaran aktif tidak dapat dihapus.', 400);
        }
        if ($find->enrollments()->count() > 0) {
            return $this->responseFailed('Tahun ajaran ini masih digunakan data siswa sehingga tidak dapat dihapus.', 400);
        }

        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

    protected function deactivateOthers($exceptId = null)
    {
        $this->model->newQuery()
            ->where('status', 'Active')
            ->when($exceptId, fn($q) => $q->where('id', '!=', $exceptId))
            ->update(['status' => 'Inactive']);
    }
}
