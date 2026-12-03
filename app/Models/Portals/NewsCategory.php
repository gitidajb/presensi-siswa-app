<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Model;

class NewsCategory extends Model
{
    protected $table = 'portal_news_categories';
    protected $fillable = [
        'portal_menu_id',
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


    function menu()
    {
        return $this->belongsTo(PortalMenus::class, 'portal_menu_id', 'id');    
    }

    function berita()
    {
        return $this->belongsTo(PortalBerita::class, 'portal_berita_id', 'id');
    }
}
