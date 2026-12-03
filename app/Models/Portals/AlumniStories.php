<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlumniStories extends Model
{
    use SoftDeletes;
    protected $table = 'portal_alumni_stories';
    protected $fillable = [
        'name',
        'year',
        'story',
        'is_active'
    ];

    function rawPayloadInsert($request)
    {
        $payload['name']        = $request->name;
        $payload['year']        = $request->year;
        $payload['story']        = $request->story;
        $payload['is_active']     = $request->is_active ? true : false;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['name']        = $request->name ?? $data->name;
        $payload['year']        = $request->year ?? $data->year;
        $payload['story']        = $request->story ?? $data->story;
        $payload['is_active']     = $request->is_active ? true : false;
        return $payload;
    }
}
