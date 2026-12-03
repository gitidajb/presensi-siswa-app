<?php

namespace App\Models\Core;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Jadwal khusus (mis. ujian) untuk rentang tanggal.
 *
 * Pada tanggal yang tercakup, rombel yang terdaftar di salah satu slot memakai jam slot-nya
 * (bukan core_attendance_schedules). Rombel yang tidak terdaftar tetap memakai jadwal reguler.
 */
class SpecialSchedule extends Model
{
    use SoftDeletes;

    protected $table = 'core_special_schedules';

    protected $fillable = [
        'school_institution_id',
        'name',
        'description',
        'start_date',
        'end_date',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    protected const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    protected static function booted()
    {
        // Filter lembaga dari session (sama seperti model Core lain). Job/scheduler tanpa session
        // memakai withoutGlobalScope('school_institution') + id lembaga eksplisit.
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('school_institution_id', session('lembaga')['id']);
            }
        });

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->id() : 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->id() : 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->id() : 1;
            $model->saveQuietly();
        });
    }

    public function slots(): HasMany
    {
        return $this->hasMany(SpecialScheduleSlot::class, 'special_schedule_id')->orderBy('sort_order')->orderBy('start_time');
    }

    /** Jadwal aktif yang mencakup tanggal tertentu. */
    public function scopeOnDate(Builder $query, $date): Builder
    {
        $date = Carbon::parse($date)->toDateString();

        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }

    /** Ada jadwal khusus aktif pada tanggal itu untuk lembaga tersebut? */
    public static function existsOn(int $institutionId, $date): bool
    {
        return static::withoutGlobalScope('school_institution')
            ->where('school_institution_id', $institutionId)
            ->onDate($date)
            ->whereHas('slots')
            ->exists();
    }

    /** Slot jadwal khusus untuk rombel pada tanggal tertentu (null = pakai jadwal reguler). */
    public static function slotFor(int $institutionId, ?int $classId, $date): ?SpecialScheduleSlot
    {
        if (!$classId) {
            return null;
        }

        return SpecialScheduleSlot::query()
            ->whereHas('schedule', function ($q) use ($institutionId, $date) {
                $q->withoutGlobalScope('school_institution')
                    ->where('school_institution_id', $institutionId)
                    ->onDate($date);
            })
            ->whereHas('classes', fn ($q) => $q->withoutGlobalScope('school_institution')->where('std_classes.id', $classId))
            ->with('schedule')
            ->first();
    }

    /**
     * Hari (nama Indonesia) yang tertimpa jadwal khusus aktif dari hari ini ke depan.
     * Dipakai menandai daftar Jadwal Presensi.
     *
     * @return array<string, array{names: string[], today: bool}>
     */
    public static function coveredWeekdays(int $maxDays = 120): array
    {
        $today  = Carbon::today();
        $result = [];

        $schedules = static::query()
            ->where('is_active', true)
            ->whereDate('end_date', '>=', $today->toDateString())
            ->whereHas('slots')
            ->get(['id', 'name', 'start_date', 'end_date']);

        foreach ($schedules as $schedule) {
            $from = $schedule->start_date->copy()->max($today);
            $to   = $schedule->end_date->copy()->min($today->copy()->addDays($maxDays));

            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $day = self::DAYS[$d->dayOfWeek];
                $result[$day]['names'][$schedule->name] = $schedule->name;
                if ($d->isSameDay($today)) {
                    $result[$day]['today'] = true;
                }
            }
        }

        foreach ($result as $day => $info) {
            $result[$day] = [
                'names' => array_values($info['names']),
                'today' => $info['today'] ?? false,
            ];
        }

        return $result;
    }
}
