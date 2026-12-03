<?php

namespace App\Services\Ppdb;

use App\Helpers\ResponderHelper;
use App\Models\Ppdb\RegistrationDocument;
use Illuminate\Support\Facades\DB;

class RegistrationDocumentServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new RegistrationDocument();
    }

    function index()
    {
        return $this->model->ordered()->get();
    }

    // Daftar dokumen aktif untuk form pendaftaran: ['required' => [...], 'optional' => [...]]
    function forRegistration(): array
    {
        $docs = $this->model->active()->ordered()->get();

        return [
            'required' => $docs->where('is_required', true)->values(),
            'optional' => $docs->where('is_required', false)->values(),
        ];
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
            return $this->responseFailed('Dokumen pendaftaran tidak ditemukan.', 404);
        }

        // TODO: tolak penghapusan jika dokumen sudah dipakai berkas pendaftar (setelah tabel berkas pendaftar dibuat);
        //       sarankan menonaktifkan (is_active = false) sebagai gantinya.
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}
