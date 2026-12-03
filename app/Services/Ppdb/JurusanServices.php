<?php

namespace App\Services\Ppdb;

use App\Helpers\ResponderHelper;
use App\Models\Ppdb\Jurusan;
use Illuminate\Support\Facades\DB;

class JurusanServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new Jurusan();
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

        if (!$find) {
            return $this->responseFailed('Jurusan tidak ditemukan.', 404);
        }

        // TODO: tolak penghapusan jika jurusan sudah dipakai data pendaftar (setelah tabel pendaftar dibuat)
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}
