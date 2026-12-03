<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\PortalTags;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PortalTagsServices
{
    use ResponderHelper;

    protected $modelPortalTags;
    public function __construct()
    {
        $this->modelPortalTags = new PortalTags();
    }

    function index() 
    {
        $query = $this->modelPortalTags->get();
        return $query;
    }


    function getAll()
    {
        return $this->modelPortalTags->whereNot('id', 1)->get();    
    }

    function finByName($name)
    {
        return $this->modelPortalTags->where('name', $name)->first();    
    }

    function edit($id)
    {
        return $this->modelPortalTags->find($id);    
    }

    function update($request ,$id)
    {   
        try {
            DB::beginTransaction();

            $find = $this->modelPortalTags->find($id);

            // Payload update
            $payload = $this->modelPortalTags->rawPayloadUpdate($request, $find);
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
            $payload = $this->modelPortalTags->rawPayloadInsert($request);
            $payload['is_active'] = $request->status == 'true' ? 1 : 0;
            // insert
            $insert = $this->modelPortalTags->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
    

    function destroy($id)
    {
        $find = $this->modelPortalTags->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

}