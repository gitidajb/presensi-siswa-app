<?php

namespace App\Models\Core;

use App\Models\Std\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceAutomatic extends Model
{
    use SoftDeletes;

    /** Status presensi yang dientri otomatis untuk peserta grup. */
    public const STATUSES = ['Hadir', 'Izin', 'Lambat', 'Bebas'];

    /** Hari aktif (urutan Senin - Minggu). */
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    protected $table = 'core_auto_attendance_groups';

    protected $fillable = [
        'school_institution_id',
        'name',
        'description',
        'start_date',
        'end_date',
        'status',
        'active_days',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'start_date'  => 'date:Y-m-d',
        'end_date'    => 'date:Y-m-d',
        'active_days' => 'array',
    ];

    protected static function booted()
    {
        // Filter by lembaga (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('core_auto_attendance_groups.school_institution_id', session('lembaga')['id']);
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
            $model->saveQuietly();
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload['school_institution_id'] = lembaga()->id;
        $payload['name']                  = $request->name;
        $payload['description']           = $request->description;
        $payload['start_date']            = $request->start_date ?: null;
        $payload['end_date']              = $request->end_date ?: null;
        $payload['status']                = $request->status ?: 'Hadir';
        $payload['active_days']           = $this->normalizeDays($request->input('active_days', []));
        $payload['is_active']             = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['name']        = $request->name ?? $data->name;
        $payload['description'] = $request->description;
        $payload['start_date']  = $request->start_date ?: null;
        $payload['end_date']    = $request->end_date ?: null;
        $payload['status']      = $request->status ?: $data->status;
        $payload['active_days'] = $this->normalizeDays($request->input('active_days', []));
        $payload['is_active']   = $request->boolean('is_active');

        return $payload;
    }

    /** Hanya nama hari yang valid, urut Senin - Minggu, tanpa duplikat. */
    protected function normalizeDays($days): array
    {
        return array_values(array_intersect(self::DAYS, (array) $days));
    }

    /** Apakah grup berjalan pada hari tertentu (nama hari bahasa Indonesia). Kosong = semua hari. */
    public function runsOnDay(string $dayName): bool
    {
        $days = $this->active_days;

        return empty($days) || in_array($dayName, $days, true);
    }

    // Relations
    public function persons()
    {
        return $this->hasMany(AttendanceAutomaticPerson::class, 'group_id');
    }

    /** Peserta bertipe siswa (tujuan awal modul ini). */
    public function studentPersons()
    {
        return $this->persons()->where('referenceable_type', Student::class);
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
}