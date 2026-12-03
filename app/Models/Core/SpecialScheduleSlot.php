<?php

namespace App\Models\Core;

use App\Models\Std\StdClass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu slot jam pada jadwal khusus, berlaku untuk beberapa rombel.
 */
class SpecialScheduleSlot extends Model
{
    use SoftDeletes;

    protected $table = 'core_special_schedule_slots';

    protected $fillable = [
        'special_schedule_id',
        'min_check_in',
        'start_time',
        'end_time',
        'max_check_out',
        'sort_order',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(SpecialSchedule::class, 'special_schedule_id')->withoutGlobalScope('school_institution');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(StdClass::class, 'core_special_schedule_slot_classes', 'slot_id', 'class_id')
            ->withTimestamps();
    }

    /**
     * Fase jendela scan pada waktu $now. Kuncinya sengaja sama dengan fase jadwal reguler
     * (ScanDashboardServices::phase) supaya aturan scan di AttendanceServices bisa dipakai ulang:
     *
     *  before_open     now <  min_check_in                  ditolak
     *  checkin_early   min_check_in <= now < start_time     check in tepat waktu
     *  checkin_urgent  start_time   <= now < end_time       check in tetap bisa, status Lambat
     *  checkout        end_time     <= now <= max_check_out check out (belum check in = in + out, Lambat)
     *  done            now > max_check_out                  ditolak
     */
    public function phaseAt(Carbon $now): string
    {
        $nowSec = $now->secondsSinceMidnight();

        if ($nowSec < $this->seconds($this->min_check_in)) {
            return 'before_open';
        }
        if ($nowSec < $this->seconds($this->start_time)) {
            return 'checkin_early';
        }
        if ($nowSec < $this->seconds($this->end_time)) {
            return 'checkin_urgent';
        }
        if ($nowSec <= $this->seconds($this->max_check_out)) {
            return 'checkout';
        }

        return 'done';
    }

    /**
     * Jadwal "bayangan" (tidak disimpan) dengan jam slot ini, untuk snapshot absensi.
     * id/tipe/hari diambil dari jadwal reguler hari itu karena snapshot jadwal mengacu ke
     * core_attendance_schedules; perbedaan jam membuat hash snapshot-nya terpisah.
     */
    public function asSnapshotSchedule(AttendanceSchedule $base): AttendanceSchedule
    {
        $copy = $base->replicate();
        $copy->id = $base->id;
        $copy->forceFill([
            'start_time'     => $this->start_time,
            'end_time'       => $this->end_time,
            'tolerance_time' => null,
            'min_check_in'   => $this->min_check_in,
            'max_check_in'   => null,
            'min_check_out'  => $this->end_time,
            'max_check_out'  => $this->max_check_out,
            'is_active'      => true,
        ]);

        return $copy;
    }

    protected function seconds($time): int
    {
        return Carbon::parse($time)->secondsSinceMidnight();
    }
}
