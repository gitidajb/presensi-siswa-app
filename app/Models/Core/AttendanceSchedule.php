<?php

namespace App\Models\Core;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class AttendanceSchedule extends Model
{
    use SoftDeletes;

    protected $table = 'core_attendance_schedules';

    /** Semua kolom jam pada jadwal absensi. */
    public const TIME_FIELDS = [
        'tolerance_time',
        'min_check_in',
        'start_time',      // Check In
        'max_check_in',
        'min_check_out',
        'end_time',        // Check Out
        'max_check_out',
    ];

    protected $fillable = [
        'school_institution_id',
        'schedule_type_id',
        'day_of_week',
        'start_time',
        'end_time',
        'tolerance_time',
        'min_check_in',
        'max_check_in',
        'min_check_out',
        'max_check_out',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('school_institution_id', session('lembaga')['id']);
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload = [
            'school_institution_id' => $request->school_institution_id,
            'schedule_type_id' => $request->schedule_type_id,
            'day_of_week' => $request->day_of_week,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'tolerance_time' => $request->tolerance_time,
            'min_check_in' => $request->min_check_in,
            'max_check_in' => $request->max_check_in,
            'min_check_out' => $request->min_check_out,
            'max_check_out' => $request->max_check_out,
            'is_active' => $request->is_active ?? true,
        ];
        return $payload;
    }

    /**
     * Payload update (edit only).
     * Hari, tipe jadwal, dan lembaga TIDAK ikut diubah. Field jam yang tidak
     * dikirim (mis. saat Libur) dibiarkan seperti nilai sebelumnya.
     */
    public function rawPayloadUpdate($request, $data)
    {
        $payload = ['is_active' => (bool) $request->is_active];

        foreach (self::TIME_FIELDS as $field) {
            $payload[$field] = $request->filled($field) ? $request->input($field) : $data->{$field};
        }

        return $payload;
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function scheduleType()
    {
        return $this->belongsTo(ScheduleType::class, 'schedule_type_id');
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