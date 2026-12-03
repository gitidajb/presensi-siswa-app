<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\AchievementSeverity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AchievementSeverityServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new AchievementSeverity();
    }

    function index()
    {
        return $this->model->all();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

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

        if ($find->categories()->count() > 0) {
            return $this->responseFailed('Tingkat prestasi ini masih digunakan kategori prestasi sehingga tidak dapat dihapus.', 400);
        }

        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}
