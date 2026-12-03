<?php
namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\ScheduleType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleTypeServices
{
    use ResponderHelper;

    protected $model;
    public function __construct()
    {
        $this->model = new ScheduleType();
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
            // inser
            $insert = $this->model->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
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
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        $find = $this->model->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
    

}