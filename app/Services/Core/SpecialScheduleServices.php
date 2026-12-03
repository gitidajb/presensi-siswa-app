<?php

namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\SpecialSchedule;
use App\Models\Core\SpecialScheduleSlot;
use App\Models\Std\StdClass;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SpecialScheduleServices
{
    use ResponderHelper;

    protected SpecialSchedule $model;

    public function __construct()
    {
        $this->model = new SpecialSchedule();
    }

    /** Data untuk form edit: jadwal + slot + id rombel per slot. */
    public function find($id): SpecialSchedule
    {
        return $this->model->newQuery()->with('slots.classes:id')->findOrFail($id);
    }

    /**
     * Rombel yang sudah dipakai jadwal khusus AKTIF lain pada rentang tanggal yang beririsan.
     *
     * @return array<int, array{class:string, schedule:string, range:string}>
     */
    public function conflicts(array $classIds, $startDate, $endDate, ?int $ignoreId = null): array
    {
        if (!$classIds) {
            return [];
        }

        $start = Carbon::parse($startDate)->toDateString();
        $end   = Carbon::parse($endDate)->toDateString();

        $others = $this->model->newQuery()
            ->where('is_active', true)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->with(['slots.classes' => fn ($q) => $q->whereIn('std_classes.id', $classIds)])
            ->get();

        $out = [];
        foreach ($others as $other) {
            foreach ($other->slots as $slot) {
                foreach ($slot->classes as $class) {
                    $out[$other->id . '-' . $class->id] = [
                        'class'    => $class->name,
                        'schedule' => $other->name,
                        'range'    => $other->start_date->format('d/m/Y') . ' - ' . $other->end_date->format('d/m/Y'),
                    ];
                }
            }
        }

        return array_values($out);
    }

    public function save($request, $id = null)
    {
        try {
            DB::beginTransaction();

            $payload = [
                'name'        => $request->name,
                'description' => $request->description,
                'start_date'  => $request->start_date,
                'end_date'    => $request->end_date,
                'is_active'   => filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN),
            ];

            if ($id) {
                $schedule = $this->model->newQuery()->findOrFail($id);
                $schedule->update($payload);
            } else {
                $schedule = $this->model->create($payload + [
                    'school_institution_id' => lembaga()->id,
                ]);
            }

            $this->syncSlots($schedule, $request->input('slots', []));

            DB::commit();

            return $this->responseSuccess(200, 'Success.', $schedule);
        } catch (\Throwable $th) {
            DB::rollBack();

            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /**
     * Slot yang sudah ada diperbarui (id dipertahankan karena dirujuk absensi lama),
     * slot baru dibuat, slot yang dihapus dari form di-soft delete.
     */
    protected function syncSlots(SpecialSchedule $schedule, array $slots): void
    {
        $existing = $schedule->slots()->get()->keyBy('id');
        $keep     = [];

        foreach (array_values($slots) as $i => $row) {
            // Simpan H:i:s (AttendanceServices::timeToSeconds membutuhkan format ini).
            $time  = fn ($v) => strlen((string) $v) === 5 ? $v . ':00' : $v;
            $attrs = [
                'min_check_in'  => $time($row['min_check_in']),
                'start_time'    => $time($row['start_time']),
                'end_time'      => $time($row['end_time']),
                'max_check_out' => $time($row['max_check_out']),
                'sort_order'          => $i,
            ];

            $slot = !empty($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($slot) {
                $slot->update($attrs);
            } else {
                $slot = SpecialScheduleSlot::create($attrs + ['special_schedule_id' => $schedule->id]);
            }

            $slot->classes()->sync($row['class_ids']);
            $keep[] = $slot->id;
        }

        $existing->except($keep)->each->delete();
    }

    public function destroy($id)
    {
        try {
            $schedule = $this->model->newQuery()->findOrFail($id);
            $schedule->slots()->delete();
            $schedule->delete();

            return $this->responseSuccess(200, 'Jadwal khusus dihapus.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /** Daftar rombel untuk pilihan di form. */
    public function classOptions()
    {
        return StdClass::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }
}
