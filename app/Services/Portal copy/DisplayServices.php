<?php
namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Configs;
use Illuminate\Support\Facades\DB;

class DisplayServices
{
    use ResponderHelper;

    protected $modelDisplay;
    public function __construct()
    {
        $this->modelDisplay = new Configs();
    }
    function update($request, $id)
    {
        try {
            DB::beginTransaction();
            if (is_array($request->key)) {
                foreach ($request->key as $key => $value) {
                    # code...
                    $find = $this->modelDisplay->find($key);
                    // Payload insert
                    $payload['value'] = $value;
                    // inser
                    $find->update($payload);
                }
            } else {

                $find = $this->modelDisplay->find($id);
                // Payload insert
                $payload = $this->modelDisplay->rawPayloadUpdate($request, $find);
                // inser
                $find->update($payload);
            }
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

}