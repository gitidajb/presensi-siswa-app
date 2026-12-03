<?php

namespace App\Http\Requests\Core;

use App\Models\Core\AttendanceSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Samakan format jam ke H:i (input time / database bisa mengirim H:i:s).
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (AttendanceSchedule::TIME_FIELDS as $field) {
            $value = $this->input($field);
            if (is_string($value) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
                $normalized[$field] = substr($value, 0, 5);
            }
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        $rules = ['is_active' => ['required', Rule::in(['0', '1', 0, 1, true, false])]];

        // Hari Libur: jam tidak wajib. Hari Aktif: semua jam wajib dan urutannya harus masuk akal.
        $active = in_array($this->input('is_active'), ['1', 1, true], true);

        foreach (AttendanceSchedule::TIME_FIELDS as $field) {
            $rules[$field] = $active ? ['required', 'date_format:H:i'] : ['nullable', 'date_format:H:i'];
        }

        if ($active) {
            $rules['min_check_in']   = array_merge($rules['min_check_in'],   ['before_or_equal:start_time']);
            $rules['tolerance_time'] = array_merge($rules['tolerance_time'], ['after_or_equal:start_time', 'before_or_equal:max_check_in']);
            $rules['max_check_in']   = array_merge($rules['max_check_in'],   ['after_or_equal:start_time']);
            $rules['end_time']       = array_merge($rules['end_time'],       ['after:start_time']);
            $rules['min_check_out']  = array_merge($rules['min_check_out'],  ['before_or_equal:end_time']);
            $rules['max_check_out']  = array_merge($rules['max_check_out'],  ['after_or_equal:end_time']);
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'tolerance_time' => 'toleransi',
            'min_check_in'   => 'min check in',
            'start_time'     => 'check in',
            'max_check_in'   => 'max check in',
            'min_check_out'  => 'min check out',
            'end_time'       => 'check out',
            'max_check_out'  => 'max check out',
            'is_active'      => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'required'                       => ':attribute wajib diisi.',
            'date_format'                    => 'Format :attribute harus jam (HH:MM).',
            'min_check_in.before_or_equal'   => 'Min check in tidak boleh lebih besar dari check in.',
            'tolerance_time.after_or_equal'  => 'Toleransi tidak boleh lebih kecil dari check in.',
            'tolerance_time.before_or_equal' => 'Toleransi tidak boleh lebih besar dari max check in.',
            'max_check_in.after_or_equal'    => 'Max check in tidak boleh lebih kecil dari check in.',
            'end_time.after'                 => 'Check out harus setelah check in.',
            'min_check_out.before_or_equal'  => 'Min check out tidak boleh lebih besar dari check out.',
            'max_check_out.after_or_equal'   => 'Max check out tidak boleh lebih kecil dari check out.',
        ];
    }
}