<?php

namespace App\Models\Sys;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolLevel extends Model
{
    use SoftDeletes;

    protected $table = 'sys_school_levels';

    protected $fillable = [
        'code',
        'name',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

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
        $payload['code']    = $request->code;
        $payload['name']    = $request->name;
        $payload['status']  = $request->status ? 'Active' : 'Inactive';
        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['code']    = $request->code ?? $data->code;
        $payload['name']    = $request->name ?? $data->name;
        $payload['status']  = $request->status ? 'active' : $data->status;
        return $payload;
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