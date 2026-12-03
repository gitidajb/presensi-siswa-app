<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AbsensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (request()->status_kehadiran == 'Izin Lambat') {
            $roles['jam_masuk']             = ['required'];
            $roles['keterangan']            = ['required'];
        }
        if (request()->status_kehadiran == 'Izin' || request()->status_kehadiran == 'Sakit') {
            $roles['keterangan']            = ['required'];
            $roles['dokumen']               = ['required','mimes:jpeg,png,jpg,gif','max:2048'];
        }
        if (request()->status_kehadiran == 'Hadir' || request()->status_kehadiran == 'Lambat') {
            $roles['jam_masuk']             = ['required'];
        }
        
        $roles['status_kehadiran']      = ['required'];
        return $roles;
    }
}
