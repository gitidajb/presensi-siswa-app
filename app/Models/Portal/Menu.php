<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;
    protected $table = 'portal_menus';
    protected $fillable = [
        'name',
        'icons',
        'url',
        'parent_id',
        'sort_order',
        'is_active',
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
        $payload['name']            = $request->name;
        $payload['icons']           = $request->icons;
        $payload['url']             = $request->url;
        $payload['parent_id']       = $request->parent_id;
        $payload['sort_order']      = $request->sort_order;
        $payload['is_active']       = $request->is_active;
        return $payload;
    }
    function rawPayloadUpdate($request , $data)
    {
        $payload['name']            = $request->name        ?? $data->name;
        $payload['icons']           = $request->icons       ?? $data->icons;
        $payload['url']             = $request->url         ?? $data->url;
        $payload['parent_id']       = $request->parent_id   ?? $data->parent_id;
        $payload['sort_order']      = $request->sort_order  ?? $data->sort_order;
        $payload['is_active']       = $request->is_active   ?? $data->is_active;
        return $payload;
    }
    
    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id');
    }

    function beritaKategori()
    {
        return $this->hasMany(NewsCategory::class, 'portal_menu_id', 'id');
    }
}
