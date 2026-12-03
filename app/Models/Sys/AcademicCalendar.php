<?php

namespace App\Models\Sys;

use App\Models\Std\StdClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcademicCalendar extends Model
{
    use SoftDeletes;

    protected $table = 'sys_academic_calendars';

    protected $fillable = [
        'school_institution_id',
        'name',
        'start_date',
        'end_date',
        'description',
        'is_attendance_exempt',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'start_date'           => 'date:Y-m-d',
        'end_date'             => 'date:Y-m-d',
        'is_attendance_exempt' => 'boolean',
    ];

    protected static function booted()
    {
        // Filter by lembaga (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('sys_academic_calendars.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->id() ?? 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload['school_institution_id'] = lembaga()->id;
        $payload['name']                  = $request->name;
        $payload['start_date']            = $request->start_date;
        $payload['end_date']              = $request->end_date;
        $payload['description']           = $request->description;
        $payload['is_attendance_exempt']  = $request->boolean('is_attendance_exempt');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['name']                 = $request->name ?? $data->name;
        $payload['start_date']           = $request->start_date ?? $data->start_date;
        $payload['end_date']             = $request->end_date ?? $data->end_date;
        $payload['description']          = $request->description;
        $payload['is_attendance_exempt'] = $request->boolean('is_attendance_exempt');

        return $payload;
    }

    // Relations
    public function classes()
    {
        return $this->belongsToMany(
            StdClass::class,
            'sys_academic_calendar_classes',
            'academic_calendar_id',
            'class_id'
        );
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Daftar kalender "bebas absen" yang aktif pada tanggal tertentu,
     * dikelompokkan per lembaga.
     *
     * Aman dipanggil dari job/queue (tanpa session): scope lembaga dilepas
     * dan pivot dibaca langsung lewat query builder.
     *
     * @return array<int, array{all: bool, class_ids: int[], names_all: string[], names_by_class: array<int, string[]>}>
     */
    public static function attendanceExemptionsOn($date): array
    {
        $calendars = static::withoutGlobalScope('school_institution')
            ->where('is_attendance_exempt', true)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->get(['id', 'school_institution_id', 'name', 'start_date', 'end_date']);

        if ($calendars->isEmpty()) {
            return [];
        }

        $links = DB::table('sys_academic_calendar_classes')
            ->whereIn('academic_calendar_id', $calendars->pluck('id'))
            ->get()
            ->groupBy('academic_calendar_id');

        $result = [];
        foreach ($calendars as $calendar) {
            $institutionId = (int) $calendar->school_institution_id;
            $noteText      = static::noteText($calendar->name, $calendar->start_date, $calendar->end_date);
            $result[$institutionId] ??= ['all' => false, 'class_ids' => [], 'names_all' => [], 'names_by_class' => []];

            $classIds = $links->get($calendar->id, collect())->pluck('class_id')->map(fn ($v) => (int) $v)->all();

            if (empty($classIds)) {
                // Tidak ada kelas dipilih = semua kelas
                $result[$institutionId]['all'] = true;
                $result[$institutionId]['names_all'][] = $noteText;
            } else {
                foreach ($classIds as $classId) {
                    $result[$institutionId]['names_by_class'][$classId][] = $noteText;
                }
                $result[$institutionId]['class_ids'] = array_values(
                    array_unique(array_merge($result[$institutionId]['class_ids'], $classIds))
                );
            }
        }

        return $result;
    }

    /**
     * Apakah siswa (lembaga + kelas) bebas absen berdasarkan hasil attendanceExemptionsOn().
     */
    public static function isExempt(array $exemptions, $institutionId, $classId): bool
    {
        $rule = $exemptions[(int) $institutionId] ?? null;

        if (!$rule) {
            return false;
        }
        if ($rule['all']) {
            return true;
        }

        return $classId !== null && in_array((int) $classId, $rule['class_ids'], true);
    }

    /**
     * Keterangan absensi untuk siswa yang bebas absen: "Nama - dari Mulai - Selesai" kalender akademik
     * (berdasarkan hasil attendanceExemptionsOn()). Bila lebih dari satu kalender berlaku,
     * digabung dengan "; ". Null bila tidak bebas absen.
     */
    public static function exemptionNote(array $exemptions, $institutionId, $classId): ?string
    {
        $rule = $exemptions[(int) $institutionId] ?? null;

        if (!$rule) {
            return null;
        }

        $names = $rule['names_all'] ?? [];
        if ($classId !== null) {
            $names = array_merge($names, $rule['names_by_class'][(int) $classId] ?? []);
        }

        $names = array_values(array_unique(array_filter($names)));

        return $names ? Str::limit(implode('; ', $names), 500, '') : null;
    }

    /** Teks keterangan absensi: "{nama} - dari {tanggal mulai} - {tanggal selesai}". */
    public static function noteText($name, $startDate, $endDate): string
    {
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';

        return trim((string) $name) . ' : Dari ' . $fmt($startDate) . ' - ' . $fmt($endDate);
    }
}