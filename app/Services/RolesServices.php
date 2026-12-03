<?php
namespace App\Services;

use App\Helpers\ResponderHelper;
use App\Models\Sys\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RolesServices
{
    use ResponderHelper;

    protected $modelRoles;
    public function __construct()
    {
        $this->modelRoles = new Role();
    }

    function index() 
    {
        $data = $this->modelRoles->orderBy('id', 'asc');
        $data->whereNot('is_main', true);
        return $data->get();
        return $this->modelRoles->all();    
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // school_institution_id tidak dikirim form -> ambil dari lembaga aktif
            $request->merge([
                'school_institution_id' => $request->school_institution_id
                    ?? (session('lembaga')['id'] ?? auth()->user()->school_institution_id),
            ]);

            $payload = $this->modelRoles->rawPayloadInsert($request);
            $insert = $this->modelRoles->create($payload);

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->modelRoles->find($id);    
    }

    function update($request ,$id)
    {
        try {
            DB::beginTransaction();

            $find = $this->modelRoles->find($id);

            // Payload update
            $payload = $this->modelRoles->rawPayloadUpdate($request, $find);
            
            // update
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        try {
            DB::beginTransaction();

            $find = $this->modelRoles->find($id);
            $find->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Success.', null);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
    

}