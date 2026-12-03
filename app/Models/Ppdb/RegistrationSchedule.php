<?php

namespace App\Models\Ppdb;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RegistrationSchedule extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT  = 'draft';
    public const STATUS_OPEN   = 'open';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT  => 'Draft',
        self::STATUS_OPEN   => 'Dibuka',
        self::STATUS_CLOSED => 'Ditutup',
    ];

    protected $table = 'ppdb_registration_schedules';

    protected $fillable = [
        'school_institution_id',
        'name',
        'start_date',
        'end_date',
        'quota',
        'status',
        'description',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date'   => 'date:Y-m-d',
        'quota'      => 'integer',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('ppdb_registration_schedules.school_institution_id', session('lembaga')['id']);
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
        $payload['school_institution_id'] = $request->school_institution_id ?? lembaga()->id;
        $payload['name']        = $request->name;
        $payload['start_date']  = $request->start_date;
        $payload['end_date']    = $request->end_date;
        $payload['quota']       = (int) ($request->quota ?? 0);
        $payload['status']      = $request->status ?? self::STATUS_DRAFT;
        $payload['description'] = $request->description;

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['name']        = $request->has('name') ? $request->name : $data->name;
        $payload['start_date']  = $request->has('start_date') ? $request->start_date : $data->start_date;
        $payload['end_date']    = $request->has('end_date') ? $request->end_date : $data->end_date;
        $payload['quota']       = $request->has('quota') ? (int) ($request->quota ?? 0) : $data->quota;
        $payload['status']      = $request->has('status') ? $request->status : $data->status;
        $payload['description'] = $request->has('description') ? $request->description : $data->description;

        return $payload;
    }

    // ---------- Scopes ----------

    // Jadwal yang berstatus dibuka
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('ppdb_registration_schedules.status', self::STATUS_OPEN);
    }

    // Jadwal yang sedang berlangsung hari ini (status dibuka & tanggal hari ini ada di rentang)
    public function scopeRunning(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->open()
            ->whereDate('ppdb_registration_schedules.start_date', '<=', $today)
            ->whereDate('ppdb_registration_schedules.end_date', '>=', $today);
    }

    // ---------- Helpers ----------

    public function isRunning(): bool
    {
        return $this->status === self::STATUS_OPEN
            && now()->between($this->start_date->copy()->startOfDay(), $this->end_date->copy()->endOfDay());
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    // ---------- Relations ----------

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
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
