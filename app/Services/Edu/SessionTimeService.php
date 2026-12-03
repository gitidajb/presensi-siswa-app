<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\SessionTime;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SessionTimeService
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new SessionTime();
    }

    public function all()
    {
        return $this->model
            ->orderBy('time_period', 'asc')
            ->get();
    }

    public function findOrFail($id)
    {
        return $this->model->findOrFail($id);
    }

    public function store($request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->check() ? auth()->user()->id : 1;

            $insert = $this->model->create($data);
            
            DB::commit();
            return $this->responseSuccess(200, 'Jam pelajaran berhasil ditambahkan', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function edit($id)
    {
        try {
            return $this->model->findOrFail($id);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 404);
        }
    }

    public function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $sessionTime = $this->model->findOrFail($id);
            $data = $request->validated();
            $data['updated_by'] = auth()->check() ? auth()->user()->id : 1;

            $sessionTime->update($data);

            DB::commit();
            return $this->responseSuccess(200, 'Jam pelajaran berhasil diperbarui', $sessionTime);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $sessionTime = $this->model->findOrFail($id);
            $sessionTime->deleted_by = auth()->check() ? auth()->user()->id : 1;
            $sessionTime->save();
            $sessionTime->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Jam pelajaran berhasil dihapus', $sessionTime);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
}
