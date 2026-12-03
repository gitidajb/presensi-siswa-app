<?php

namespace App\Models\Portal;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tags extends Model
{
    use SoftDeletes;
    protected $table = 'portal_tags';

    protected $fillable = [
        'name',
        'slug',
        'color',
        'is_active'
    ];

     public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by = auth()->check() ? auth()->user()->id : 1;
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->check() ? auth()->user()->id : 1;
        });
    }

    function rawPayloadInsert($request)
    {
        $payload['name']        = $request->name;
        $payload['slug']        = $request->slug;
        $payload['color']        = $request->color;
        $payload['is_active']     = $request->is_active ? true : false;

        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['name']        = $request->name ?? $data->name;
        $payload['slug']        = $request->slug ?? $data->slug;
        $payload['color']        = $request->color ?? $data->color;
        $payload['is_active']     = $request->is_active ? true : false;

        return $payload;
    }

    function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
    function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }   
}
