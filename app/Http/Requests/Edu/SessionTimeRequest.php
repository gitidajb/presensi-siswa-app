<?php

namespace App\Http\Requests\Edu;

use Illuminate\Foundation\Http\FormRequest;

class SessionTimeRequest extends FormRequest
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
        return [
            'time_period' => 'required|integer|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'description' => 'required|string|max:500'
        ];
    }

    public function messages(): array
    {
        return [
            'time_period.required' => 'Periode jam pelajaran harus diisi',
            'time_period.max' => 'Periode jam pelajaran maksimal 100 karakter',
            'start_time.required' => 'Jam mulai harus diisi',
            'start_time.date_format' => 'Jam mulai harus format HH:MM',
            'end_time.required' => 'Jam selesai harus diisi',
            'end_time.date_format' => 'Jam selesai harus format HH:MM',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai',
            'description.max' => 'Deskripsi maksimal 500 karakter'
        ];
    }
}
