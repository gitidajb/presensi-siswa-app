<?php

namespace App\Models\Portal;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class News extends Model
{
    use SoftDeletes;
    protected $table = 'portal_news';
    protected $fillable = [
        'title',
        'content',
        'thumbnail',
        'description',
        'slug',
        'is_published',
        'is_carousel',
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
        $payload['title']           = $request->title;
        $payload['content']         = $request->content;
        $payload['thumbnail']       = null; // diisi PortalBeritaServices setelah file diunggah
        $payload['description']     = $request->description;
        $payload['slug']            = $request->slug;
        $payload['is_published']      = $request->is_published ? 1 : 0;
        $payload['is_carousel']     = $request->is_carousel ? 1 : 0;
        return $payload;
    }
    function rawPayloadUpdate($request , $data)
    {
        $payload['title']           = $request->title       ?? $data->title;
        $payload['content']         = $request->content     ?? $data->content;
        $payload['thumbnail']       = $data->thumbnail;     // diganti PortalBeritaServices bila ada upload baru
        $payload['description']     = $request->description ?? $data->description;
        $payload['slug']            = $request->slug        ?? $data->slug;
        $payload['is_published']      = $request->is_published  ? 1 : 0;
        $payload['is_carousel']     = $request->is_carousel ? 1 : 0;
        return $payload;
    }

    /** URL thumbnail (mengikuti MEDIA_DISK: lokal / Google Drive / S3). Kosong -> null. */
    public function getThumbnailUrlAttribute(): ?string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->thumbnail, null);
    }

    public function tags()
    {
        return $this->hasMany(PortalBeritaTags::class, 'portal_berita_id', 'id');
    }


    public function komentars()
    {
        return $this->hasMany(PortalKomentar::class, 'portal_berita_id')->where('parent_id', null);
    }

    public function komentarsAll()
    {
        return $this->hasMany(PortalKomentar::class, 'portal_berita_id');
    }

    function kategoris()
    {
        return $this->hasMany(PortalBeritaKategori::class);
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