<?php

namespace App\Services\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Sys\Boarding;
use Illuminate\Support\Facades\DB;

class BoardingServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new Boarding();
    }

    function index()
    {
        return $this->model->orderBy('name')->get();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);
            $insert  = $this->model->create($payload);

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

            // Kapasitas tidak boleh lebih kecil dari jumlah penghuni aktif saat ini.
            if ($request->filled('capacity')) {
                $occupants = $find->studentBoardings()->active()->count();
                if ((int) $request->capacity < $occupants) {
                    DB::rollBack();
                    return $this->responseFailed("Kapasitas tidak boleh kurang dari jumlah penghuni aktif saat ini ({$occupants} siswa).", 400);
                }
            }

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
        try {
            $find = $this->model->find($id);
            if (!$find) {
                return $this->responseFailed('Data asrama tidak ditemukan.', 404);
            }
            // Asrama terhubung ke siswa lewat std_student_boardings.
            if ($find->studentBoardings()->exists()) {
                return $this->responseFailed('Asrama ini masih memiliki riwayat penghuni sehingga tidak dapat dihapus. Nonaktifkan saja bila sudah tidak dipakai.', 400);
            }
            $find->delete();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }
}
