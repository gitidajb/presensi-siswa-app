<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AbsensiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        return [
            'id'                        => $this->id,
            'siswa_id'                  => $this->siswa_id,
            'tanggal_masuk'             => $this->tanggal_masuk,
            'format_tanggal_masuk'      => Carbon::parse($this->tanggal_masuk)->format('H:i:s'),
            'tanggal_keluar'            => $this->tanggal_keluar,
            'format_tanggal_keluar'     => $this->tanggal_keluar,
            'status_kehadiran'          => $this->status_kehadiran,
            'terlambat'                 => $this->terlambat,
            'lebih_cepat'               => $this->lebih_cepat,
            'created_at'                => $this->created_at,
            'updated_at'                => $this->updated_at,
        ];
        return parent::toArray($request);
    }
}
