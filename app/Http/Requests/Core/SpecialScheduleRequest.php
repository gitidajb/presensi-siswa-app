<?php

namespace App\Http\Requests\Core;

use App\Services\Core\SpecialScheduleServices;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SpecialScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Samakan jam ke H:i (input time bisa mengirim H:i:s).
        $slots = $this->input('slots');
        if (!is_array($slots)) {
            return;
        }

        foreach ($slots as $i => $slot) {
            foreach (['min_check_in', 'start_time', 'end_time', 'max_check_out'] as $field) {
                $v = $slot[$field] ?? null;
                if (is_string($v) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $v)) {
                    $slots[$i][$field] = substr($v, 0, 5);
                }
            }
        }

        $this->merge(['slots' => $slots]);
    }

    public function rules(): array
    {
        return [
            'name'                    => ['required', 'string', 'max:150'],
            'description'             => ['nullable', 'string', 'max:1000'],
            'start_date'              => ['required', 'date'],
            'end_date'                => ['required', 'date', 'after_or_equal:start_date'],
            'is_active'               => ['required', Rule::in(['0', '1', 0, 1, true, false])],
            'slots'                   => ['required', 'array', 'min:1'],
            'slots.*.id'              => ['nullable', 'integer'],
            'slots.*.min_check_in'    => ['required', 'date_format:H:i'],
            'slots.*.start_time'      => ['required', 'date_format:H:i'],
            'slots.*.end_time'        => ['required', 'date_format:H:i'],
            'slots.*.max_check_out'   => ['required', 'date_format:H:i'],
            'slots.*.class_ids'       => ['required', 'array', 'min:1'],
            'slots.*.class_ids.*'     => ['integer', 'distinct', Rule::exists('std_classes', 'id')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $slots = $this->input('slots', []);
            $seen  = [];

            foreach ($slots as $i => $slot) {
                $n = $i + 1;

                if ($slot['min_check_in'] > $slot['start_time']) {
                    $v->errors()->add("slots.$i.min_check_in", "Slot $n: min check in tidak boleh lebih besar dari jam mulai.");
                }
                if ($slot['end_time'] <= $slot['start_time']) {
                    $v->errors()->add("slots.$i.end_time", "Slot $n: jam selesai harus setelah jam mulai.");
                }
                if ($slot['max_check_out'] < $slot['end_time']) {
                    $v->errors()->add("slots.$i.max_check_out", "Slot $n: max check out tidak boleh lebih kecil dari jam selesai.");
                }

                // Satu rombel hanya boleh di satu slot dalam jadwal yang sama.
                foreach ($slot['class_ids'] as $classId) {
                    if (isset($seen[$classId])) {
                        $v->errors()->add("slots.$i.class_ids", "Slot $n: rombel sudah dipakai di slot {$seen[$classId]}.");
                        break;
                    }
                    $seen[$classId] = $n;
                }
            }

            if ($v->errors()->isNotEmpty() || !filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN)) {
                return;
            }

            // Rombel yang sama tidak boleh ada di dua jadwal khusus aktif dengan tanggal yang beririsan.
            $conflicts = (new SpecialScheduleServices())->conflicts(
                array_keys($seen),
                $this->input('start_date'),
                $this->input('end_date'),
                $this->route('id') ? (int) $this->route('id') : null
            );

            foreach ($conflicts as $c) {
                $v->errors()->add('slots', "Rombel {$c['class']} sudah ada di jadwal khusus \"{$c['schedule']}\" ({$c['range']}).");
            }
        });
    }

    public function attributes(): array
    {
        return [
            'name'       => 'nama',
            'start_date' => 'tanggal mulai',
            'end_date'   => 'tanggal selesai',
            'is_active'  => 'status',
            'slots'      => 'slot jam',
        ];
    }

    public function messages(): array
    {
        return [
            'required'                 => ':attribute wajib diisi.',
            'date_format'              => 'Format jam harus HH:MM.',
            'end_date.after_or_equal'  => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'slots.required'           => 'Minimal satu slot jam.',
            'slots.min'                => 'Minimal satu slot jam.',
            'slots.*.class_ids.required' => 'Pilih minimal satu rombel pada setiap slot.',
            'slots.*.class_ids.min'    => 'Pilih minimal satu rombel pada setiap slot.',
        ];
    }
}
