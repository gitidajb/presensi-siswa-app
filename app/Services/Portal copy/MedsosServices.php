<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\Medsos;
use Illuminate\Support\Facades\DB;

class MedsosServices
{
    use ResponderHelper;

    protected $modelMedsos;
    public function __construct()
    {
        $this->modelMedsos = new Medsos();
    }

    function medsos() 
    {
        $query = $this->modelMedsos->get();
        return $query;
    }
    function store($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelMedsos->rawPayloadInsert($request);
            if ($request->hasFile('icon')) {
                $files = $request->file('icon');
                $path = $files->store('medsos/icon', 'public');
                $payload['icon'] = $path;
            }
            $this->modelMedsos->create($payload);
            // Payload insert
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        // $query = $this->modelMedsos->get();
    }


    function edit($id)
    {
        return $this->modelMedsos->find($id);    
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelMedsos->find($id);
            $payload = $this->modelMedsos->rawPayloadUpdate($request, $find);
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
        $query = $this->modelMedsos->get();
    }


    function destroy($id)
    {
        $find = $this->modelMedsos->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.');
    }

}