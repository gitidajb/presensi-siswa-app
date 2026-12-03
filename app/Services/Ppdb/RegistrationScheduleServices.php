<?php

namespace App\Services\Ppdb;

use App\Helpers\ResponderHelper;
use App\Models\Ppdb\RegistrationSchedule;
use Illuminate\Support\Facades\DB;

class RegistrationScheduleServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new RegistrationSchedule();
    }

    function index()
    {
        return $this->model->all();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);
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

        if (!$find) {
            return $this->responseFailed('Jadwal pendaftaran tidak ditemukan.', 404);
        }

        // TODO: tolak penghapusan jika jadwal sudah dipakai data pendaftar (setelah tabel pendaftar dibuat)
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}
