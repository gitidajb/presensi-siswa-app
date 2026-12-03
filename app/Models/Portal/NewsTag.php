<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsTag extends Model
{
    use SoftDeletes;
    protected $table = 'portal_news_tags';

    protected $fillable = [
        'portal_tag_id',
        'portal_news_id',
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
        $payload['portal_tag_id'] = $request->portal_tag_id;
        $payload['portal_news_id'] = $request->portal_news_id;
        return $payload;
    }

    function rawPayloadUpdate($request , $data)
    {
        $payload['portal_tag_id'] = $request->portal_tag_id ?? $data->portal_tag_id;
        $payload['portal_news_id'] = $request->portal_news_id ?? $data->portal_news_id;
        return $payload;
    }

    public function tag()
    {
        return $this->belongsTo(Tag::class, 'portal_tag_id', 'id');
    }

    public function berita()
    {
        return $this->belongsTo(News::class, 'portal_news_id', 'id');
    }
}
