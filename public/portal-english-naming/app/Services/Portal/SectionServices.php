<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\Section;
use Illuminate\Support\Facades\DB;

class SectionServices
{
    use ResponderHelper;

    protected $modelSection;
    public function __construct()
    {
        $this->modelSection = new Section();
    }

    function index() 
    {
        $query = $this->modelSection
            ->with('menu.beritaKategori.berita')
            ->with(['menu.beritaKategori' => function ($query) {
                $query->orderBy('id', 'desc')->limit(4);
            }])
            ->whereHas('menu', function ($query) {
                $query->whereHas('beritaKategori', function ($query) {
                    $query->whereHas('berita', function ($query) {
                        $query->where('is_published', true);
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
            $payload = $this->modelSection->rawPayloadInsert($request);
            $this->modelSection->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelSection->get();
    }


    function edit($id)
    {
        return $this->modelSection->find($id);    
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelSection->find($id);
            $payload = $this->modelSection->rawPayloadUpdate($request, $find);
            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
        $query = $this->modelSection->get();
    }


    function destroy($id)
    {
        $find = $this->modelSection->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.');
    }

}