<?php
namespace App\Services\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Kelas;
use App\Models\Sys\SchoolLevel;
use Illuminate\Support\Facades\DB;

class SchoolLevelServices
{
    use ResponderHelper;

    protected $modelSchoolLevel;
    public function __construct()
    {
        $this->modelSchoolLevel = new SchoolLevel();
    }

    function index() 
    {
        return $this->modelSchoolLevel->all();    
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->modelSchoolLevel->rawPayloadInsert($request);
            // inser
            $insert = $this->modelSchoolLevel->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->modelSchoolLevel->find($id);    
    }

    function update($request ,$id)
    {
        try {
            DB::beginTransaction();

            $find = $this->modelSchoolLevel->find($id);

            // Payload insert
            $payload = $this->modelSchoolLevel->rawPayloadUpdate($request, $find);
            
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
        $find = $this->modelSchoolLevel->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

}