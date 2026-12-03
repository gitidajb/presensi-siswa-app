<?php
namespace App\Services;

use App\Helpers\ResponderHelper;
use App\Models\Jadwal;
use App\Models\LembagaSekolah;
use Illuminate\Support\Facades\DB;

class LembagaSekolahServices
{
    use ResponderHelper;

    protected $modelLembagaSekolah;
    protected $modelJadwal;
    public function __construct()
    {
        $this->modelLembagaSekolah = new LembagaSekolah();
        $this->modelJadwal = new Jadwal();
    }

    function index() 
    {
        return $this->modelLembagaSekolah->all();    
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->modelLembagaSekolah->rawPayloadInsert($request);
            // inser
            $insert = $this->modelLembagaSekolah->create($payload);

            $lembagaId = $insert->id;
            foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $key => $value) {
                $data = [
                    'lembaga_sekolah_id'    => $lembagaId,
                    'hari'                  => $value,
                    'jam_mulai'             => '07:00:00',
                    'jam_selesai'           => '12:00:00',
                    'status'                => 'Aktif',
                ];
                $this->modelJadwal->create($data);
            }

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->modelLembagaSekolah->find($id);    
    }

    function update($request ,$id)
    {
        try {
            DB::beginTransaction();

            $find = $this->modelLembagaSekolah->find($id);

            // Payload insert
            $payload = $this->modelLembagaSekolah->rawPayloadUpdate($request, $find);
            
            // inser
            $find->update($payload);

            DB::commit();
            session(['lembaga' => $find]);

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function display($request, $id)
    {
        try {
            DB::beginTransaction();
            $find = $this->modelLembagaSekolah->find($id);
            if ($request->hasFile('logo')) {
                $files = $request->file('logo');
                $path = $files->store('lembaga/logo', 'public');
                $payload['logo'] = $path;
            }
            $payload['background'] = $request->background;
            $payload['text_color'] = $request->text_color;
            $find->update($payload);
            // inser
            DB::commit();
            session(['lembaga' => $find]);

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            //throw $th;
        }
        
    }

    function destroy($id)
    {
        $find = $this->modelLembagaSekolah->find($id);
        $find->jadwal()->delete();
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);    
    }

}