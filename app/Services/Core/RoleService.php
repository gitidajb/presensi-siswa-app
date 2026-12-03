<?php

namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\Role;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class RoleService
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new Role();
    }

    public function all()
    {
        return $this->model
            ->where('is_active', true)
            ->orderBy('name', 'asc')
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
            $data['school_institution_id'] = auth()->user()->school_institution_id;
            $data['created_by'] = auth()->id();

            $insert = $this->model->create($data);
            $payloadSchedulesTypes = [];
            if (!empty($request->schedules_types)) {
                foreach ($request->schedules_types as $schedule_type_id) {
                    $payloadSchedulesTypes[] = [
                        'schedule_type_id' => $schedule_type_id,
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            $insert->schedulesTypes()->createMany($payloadSchedulesTypes);
            
            DB::commit();
            return $this->responseSuccess(200, 'Divisi berhasil ditambahkan', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function edit($id)
    {
        try {
            return $this->model->with('schedulesTypes')->findOrFail($id);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 404);
        }
    }

    public function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $role = $this->model->findOrFail($id);
            $data = $request->validated();
            $data['updated_by'] = auth()->id();

            $role->update($data);

            // Update schedules types
            $role->schedulesTypes()->delete();
            $payloadSchedulesTypes = [];
            if (!empty($request->schedules_types)) {
                foreach ($request->schedules_types as $schedule_type_id) {
                    $payloadSchedulesTypes[] = [
                        'schedule_type_id' => $schedule_type_id,
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            $role->schedulesTypes()->createMany($payloadSchedulesTypes);

            DB::commit();
            return $this->responseSuccess(200, 'Divisi berhasil diperbarui', $role);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $role = $this->model->findOrFail($id);
            $role->deleted_by = auth()->id();
            $role->save();
            $role->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Divisi berhasil dihapus', $role);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

}
