<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialMedia extends Model
{
    use SoftDeletes;
    protected $table = 'portal_social_media';
    protected $fillable = [
        'name',
        'url',
        'icon',
        'is_published',
    ];

    function rawPayloadInsert($request)
    {
        $payload['name']        = $request->name;
        $payload['url']        = $request->url;
        $payload['icon']        = $request->icon;
        $payload['is_published'] = $request->is_publish == 'on' ? 1 : 0;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['name']        = $request->name ?? $data->name;
        $payload['url']        = $request->url ?? $data->url;
        $payload['icon']        = $request->icon ?? $data->icon;
        $payload['is_published'] = $request->is_publish == 'on' ? 1 : 0;
        return $payload;
    }
}
