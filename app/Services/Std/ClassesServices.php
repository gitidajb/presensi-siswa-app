<?php
namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Models\Std\StdClass;
use Illuminate\Support\Facades\DB;

class ClassesServices
{
    use ResponderHelper;

    protected $model;
    public function __construct()
    {
        $this->model = new StdClass();
    }

    function index() 
    {
        return $this->model->orderBy('sort_order')->get();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->model->rawPayloadInsert($request);
            // inser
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

    function update($request ,$id)
    {
        try {
            DB::beginTransaction();

            $find = $this->model->find($id);

            // Payload insert
            $payload = $this->model->rawPayloadUpdate($request, $find);
            
            // inser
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
                return $this->responseFailed('Data kelas tidak ditemukan.', 404);
            }
            // Kelas terhubung ke siswa lewat std_student_classrooms.
            if ($find->classrooms()->exists()) {
                return $this->responseFailed('Kelas ini masih digunakan siswa sehingga tidak dapat dihapus.', 400);
            }
            $find->delete();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

}