<?php

namespace App\Models\Sys;

use App\Models\Std\StudentBoarding;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Boarding extends Model
{
    use SoftDeletes;

    protected $table = 'sys_boardings';

    public const TYPES = ['Putra', 'Putri', 'Campur'];

    protected $fillable = [
        'school_institution_id',
        'code',
        'name',
        'type',
        'capacity',
        'location',
        'supervisor_name',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity'  => 'integer',
    ];

    protected static function booted()
    {
        // Filter per lembaga (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('sys_boardings.school_institution_id', session('lembaga')['id']);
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
        $payload['school_institution_id'] = $request->school_institution_id ?? lembaga()->id;
        $payload['code']                  = strtoupper(trim($request->code));
        $payload['name']                  = trim($request->name);
        $payload['type']                  = $request->type ?: 'Campur';
        $payload['capacity']              = $request->filled('capacity') ? (int) $request->capacity : null;
        $payload['location']              = $request->location;
        $payload['supervisor_name']       = $request->supervisor_name;
        $payload['description']           = $request->description;
        $payload['is_active']             = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $data->school_institution_id;
        $payload['code']                  = $request->filled('code') ? strtoupper(trim($request->code)) : $data->code;
        $payload['name']                  = $request->filled('name') ? trim($request->name) : $data->name;
        $payload['type']                  = $request->filled('type') ? $request->type : $data->type;
        $payload['capacity']              = $request->filled('capacity') ? (int) $request->capacity : null;
        $payload['location']              = $request->location;
        $payload['supervisor_name']       = $request->supervisor_name;
        $payload['description']           = $request->description;
        // Checkbox yang tidak dicentang tidak terkirim, jadi dianggap nonaktif.
        $payload['is_active']             = $request->boolean('is_active');

        return $payload;
    }

    /** Apakah asrama ini boleh dihuni siswa dengan gender tertentu (L / P). */
    public function acceptsGender(?string $gender): bool
    {
        if (!$gender || $this->type === 'Campur') {
            return true;
        }

        return ($this->type === 'Putra' && $gender === 'L') || ($this->type === 'Putri' && $gender === 'P');
    }

    // Relations
    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function studentBoardings()
    {
        return $this->hasMany(StudentBoarding::class, 'boarding_id');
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
