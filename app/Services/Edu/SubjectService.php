<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\Subject;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SubjectService
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new Subject();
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
            $data['school_institution_id'] = session('lembaga')['id'] ?? 1;
            $data['created_by'] = auth()->check() ? auth()->user()->id : 1;

            $insert = $this->model->create($data);
            
            DB::commit();
            return $this->responseSuccess(200, 'Mata pelajaran berhasil ditambahkan', $insert);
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

            $subject = $this->model->findOrFail($id);
            $data = $request->validated();
            $data['updated_by'] = auth()->check() ? auth()->user()->id : 1;

            $subject->update($data);

            DB::commit();
            return $this->responseSuccess(200, 'Mata pelajaran berhasil diperbarui', $subject);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $subject = $this->model->findOrFail($id);
            $subject->deleted_by = auth()->check() ? auth()->user()->id : 1;
            $subject->save();
            $subject->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Mata pelajaran berhasil dihapus', $subject);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
}
