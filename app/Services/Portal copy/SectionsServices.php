<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\Sections;
use Illuminate\Support\Facades\DB;

class SectionsServices
{
    use ResponderHelper;

    protected $modelSections;
    public function __construct()
    {
        $this->modelSections = new Sections();
    }

    function index() 
    {
        $query = $this->modelSections
            ->with('menu.beritaKategori.berita')
            ->with(['menu.beritaKategori' => function ($query) {
                $query->orderBy('id', 'desc')->limit(4);
            }])
            ->whereHas('menu', function ($query) {
                $query->whereHas('beritaKategori', function ($query) {
                    $query->whereHas('berita', function ($query) {
                        $query->where('is_publish', true);
                    });
                });
            })
            ->get();

        return $query;
    }
    function store($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelSections->rawPayloadInsert($request);
            $this->modelSections->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelSections->get();
    }


    function edit($id)
    {
        return $this->modelSections->find($id);    
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelSections->find($id);
            $payload = $this->modelSections->rawPayloadUpdate($request, $find);
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelSections->get();
    }


    function destroy($id)
    {
        $find = $this->modelSections->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.');
    }

}