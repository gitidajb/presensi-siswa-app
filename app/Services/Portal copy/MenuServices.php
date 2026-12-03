<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\Menus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MenuServices
{
    use ResponderHelper;

    protected $modelMenu;
    public function __construct()
    {
        $this->modelMenu = new Menus();
    }

    function index() 
    {
        $query = $this->modelMenu->whereNull('parent_id')->get();
        foreach ($query as $key => &$child) {
            $child->children = $this->getCategoryChildren($child->id);
        }
        return $query;
    }


    function getAll()
    {
        return $this->modelMenu->whereNot('id', 1)->get();    
    }

    function finByName($name)
    {
        return $this->modelMenu->where('name', $name)->first();    
    }

    private function getCategoryChildren($parentId){
        $categories = Menus::orderBy('sort_order', 'asc')->where('parent_id', $parentId)->get();
        foreach ($categories as &$category) {
            $category->children = $this->getCategoryChildren($category->id);
        }
        return $categories;
    }

    function json() 
    {
        $data = $this->modelMenu->orderBy('id', 'asc')->get();
        // return $data;
        // $result = [];
        Carbon::setLocale('id');
        
        $hari = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 0]; 
        foreach ($data as $key => $value) {
            $result[$hari[$value->hari]] = [
                'id'            => $value->id,
                'hari'          => $value->hari,
                'jam_mulai'     => $value->jam_mulai,
                'jam_selesai'   => $value->jam_selesai,
                'status'        => $value->status,
                'now'           => Carbon::parse(Carbon::now())->translatedFormat('l, j F Y')
            ];
        }
        return json_encode($result);    
    }

    function edit($id)
    {
        return $this->modelMenu->with('parent')->find($id);    
    }

    function update($request ,$id)
    {   
        try {
            DB::beginTransaction();

            $find = $this->modelMenu->find($id);

            // Payload update
            $payload = $this->modelMenu->rawPayloadUpdate($request, $find);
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
            $payload = $this->modelMenu->rawPayloadInsert($request);
            $payload['is_active'] = $request->status == 'true' ? 1 : 0;

            if (!$request->parent_id) {
                $payload['sort_order'] = $this->modelMenu->count() + 1;
            } else {
                $payload['sort_order'] = $this->modelMenu->where('parent_id', $request->parent_id)->count() + 1;
            }
            // insert
            $insert = $this->modelMenu->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
    

    function destroy($id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelMenu->find($id);
            $find->children()->delete();
            $find->delete();
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

}