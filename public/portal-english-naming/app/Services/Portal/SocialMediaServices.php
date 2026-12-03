<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\SocialMedia;
use Illuminate\Support\Facades\DB;

class SocialMediaServices
{
    use ResponderHelper;

    protected $modelSocialMedia;
    public function __construct()
    {
        $this->modelSocialMedia = new SocialMedia();
    }

    function index()
    {
        $query = $this->modelSocialMedia->get();
        return $query;
    }
    function store($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelSocialMedia->rawPayloadInsert($request);
            if ($request->hasFile('icon')) {
                $files = $request->file('icon');
                $path = $files->store('medsos/icon', 'public');
                $payload['icon'] = $path;
            }
            $this->modelSocialMedia->create($payload);
            // Payload insert
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        // $query = $this->modelSocialMedia->get();
    }


    function edit($id)
    {
        return $this->modelSocialMedia->find($id);    
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelSocialMedia->find($id);
            $payload = $this->modelSocialMedia->rawPayloadUpdate($request, $find);
            if ($request->hasFile('icon')) {
                $files = $request->file('icon');
                $path = $files->store('medsos/icon', 'public');
                $payload['icon'] = $path;
            }
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelSocialMedia->get();
    }


    function destroy($id)
    {
        $find = $this->modelSocialMedia->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.');
    }

}