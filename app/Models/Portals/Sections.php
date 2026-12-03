<?php

namespace App\Models\Portal;
use Illuminate\Database\Eloquent\Model;

class Sections extends Model
{
    protected $table = 'portal_sections';
    protected $fillable = [
        'title',
        'description',
        'portal_menu_id',
        'is_background',
        'is_active'
    ];

    function rawPayloadInsert($request)
    {
        $payload['title']               = $request->title;
        $payload['description']         = $request->description;
        $payload['portal_menu_id']      = $request->portal_menu_id;
        $payload['is_background']       = $request->is_background ? 1 : 0;
        $payload['is_active']           = $request->is_active ? true : false;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['title']               = $request->title ?? $data->title;
        $payload['description']         = $request->description ?? $data->description;
        $payload['portal_menu_id']      = $request->portal_menu_id ?? $data->portal_menu_id;
        $payload['is_background']       = $request->is_background ? 1 : 0;
        $payload['is_active']           = $request->is_active ? true : false;
        return $payload;
    }

    function menu()
    {
        return $this->belongsTo(PortalMenus::class , 'portal_menu_id');    
    }

    
}
