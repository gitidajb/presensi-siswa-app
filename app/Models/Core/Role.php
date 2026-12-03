<?php

namespace App\Models\Core;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;


class Role extends Model
{
    use SoftDeletes;
    protected $table = 'core_roles';

    protected $fillable = [
        'school_institution_id',
        'code',
        'name',
        'description',
        'is_active'
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('core_roles.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
            $model->school_institution_id = lembaga()->id;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    public static function rawPayloadInsert($request)
    {
        return [
            'school_institution_id' => lembaga()->id,
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->is_active,
        ];
    }

    public static function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => lembaga()->id,
            'code' => $request->code ?? $data->code,
            'name' => $request->name ?? $data->name,
            'description' => $request->description ?? $data->description,
            'is_active' => $request->is_active ?? $data->is_active,
        ];
    }

    // Relations
    public function schoolInstitution() {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function schedulesTypes()
    {
        return $this->hasMany(RoleSchedulesType::class, 'role_id');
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
