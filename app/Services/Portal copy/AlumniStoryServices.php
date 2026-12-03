<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\AlumniStories;
use Illuminate\Support\Facades\DB;

class AlumniStoryServices
{
    use ResponderHelper;

    protected $modelAlumniStory;
    public function __construct()
    {
        $this->modelAlumniStory = new AlumniStories();
    }

    function index() 
    {
        $query = $this->modelAlumniStory->get();
        return $query;
    }
    function store($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelAlumniStory->rawPayloadInsert($request);
            $this->modelAlumniStory->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelAlumniStory->get();
    }


    function edit($id)
    {
        return $this->modelAlumniStory->find($id);    
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelAlumniStory->find($id);
            $payload = $this->modelAlumniStory->rawPayloadUpdate($request, $find);
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelAlumniStory->get();
    }


    function destroy($id)
    {
        $find = $this->modelAlumniStory->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.');
    }

}