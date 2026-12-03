<?php

namespace App\Models\Portal;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $table = 'portal_comments';
    protected $fillable = [
        'name',
        'email',
        'user_id',
        'portal_news_id',
        'comment',
        'parent_id',
        'is_publish'
    ];

    public static function boot()
    {
        parent::boot();

    }

    function rawPayloadInsert($request)
    {
        $payload['comment']             = $request->comment;
        $payload['parent_id']           = $request->parent_id;
        $payload['portal_news_id']      = $request->portal_news_id;
        return $payload;
    }
    function rawPayloadUpdate($request , $data)
    {
        $payload['comment']             = $request->comment ?? $data->comment;
        $payload['parent_id']           = $request->parent_id ?? $data->parent_id;
        $payload['portal_news_id']      = $request->portal_news_id ?? $data->portal_news_id;
        return $payload;
    }

    function childrents()
    {
        return $this->hasMany(PortalKomentar::class, 'parent_id');    
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function reply()
    {
        return $this->hasMany(PortalKomentar::class, 'parent_id', 'id');
    }
}
