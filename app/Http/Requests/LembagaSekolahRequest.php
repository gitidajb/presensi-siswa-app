<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LembagaSekolahRequest extends FormRequest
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
        if (request()->routeIs('lembaga.display')) {
            return [
                'logo'       => ['nullable', 'mimes:png,jpg,jpeg,gif'],
                'background' => ['nullable', 'max:2048'],
                'text_color' => ['nullable', 'max:2048'],
            ];
        }
        if (request()->routeIs('lembaga.update')) {
            return [
                'nama_lembaga'              => ['required', 'max:255'],
                'tingkat'                   => ['required', 'max:255', 'in:Sekolah Dasar,Menengah Pertama,Menengah Atas,Menengah Kejuruan'],
                'nama_kepala_sekolah'       => ['nullable', 'max:255']
            ];
        }
        return [
            'nama_lembaga'              => ['required', 'max:255'],
            'tingkat'                   => ['required', 'max:255', 'in:Sekolah Dasar,Menengah Pertama,Menengah Atas,Menengah Kejuruan'],
            'nama_kepala_sekolah'       => ['nullable', 'max:255']
        ];
    }
}
