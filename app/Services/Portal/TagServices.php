<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\Tag;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TagServices
{
    use ResponderHelper;

    protected $modelTag;
    public function __construct()
    {
        $this->modelTag = new Tag();
    }

    function index() 
    {
        $query = $this->modelTag->get();
        return $query;
    }


    function getAll()
    {
        return $this->modelTag->whereNot('id', 1)->get();    
    }

    function findByName($name)
    {
        return $this->modelTag->where('name', $name)->first();    
    }

    function edit($id)
    {
        return $this->modelTag->find($id);    
    }

    function update($request ,$id)
    {   
        try {
            DB::beginTransaction();

            $find = $this->modelTag->find($id);

            // Payload update
            $payload = $this->modelTag->rawPayloadUpdate($request, $find);
            $payload['is_active'] = $request->status == 'true' ? 1 : 0;
            // update
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->modelTag->rawPayloadInsert($request);
            $payload['is_active'] = $request->status == 'true' ? 1 : 0;
            // insert
            $insert = $this->modelTag->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
    

    function destroy($id)
    {
        $find = $this->modelTag->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

}