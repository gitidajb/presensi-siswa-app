<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CardTemplate extends Model
{
    use SoftDeletes;
    protected $table = 'core_card_templates';


    protected $fillable = [
        'name',
        'bg_card_front',
        'bg_card_back',
        'content_front',
        'content_back',
        'text_element_front',
        'text_element_back',
        'is_active',
    ];

    protected $casts = [
        'text_element_front' => 'array',
        'text_element_back' => 'array',
        'is_active' => 'boolean',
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
        $payload = [
            'name'                  => $request->name,
            'bg_card_front'         => uploadFile($request->file('card_front'), 'card_templates', 'public'),
            'bg_card_back'          => uploadFile($request->file('card_back'), 'card_templates', 'public'),
            'content_front'         => $request->content_front,
            'content_back'          => $request->content_back,
            'text_element_front'    => $request->text_element_front,
            'text_element_back'     => $request->text_element_back,
            'is_active'             => $request->is_active ?? false,
        ];
        return $payload;
    }
    
    public function rawPayloadUpdate($request, $data)
    {
        $payload = [
            'name'                  => $request->name ?? $data->name,
            'bg_card_front'         => $request->hasFile('card_front') ? uploadFile($request->file('card_front'), 'card_templates', 'public') : $data->bg_card_front,
            'bg_card_back'          => $request->hasFile('card_back') ? uploadFile($request->file('card_back'), 'card_templates', 'public') : $data->bg_card_back,
            'content_front'         => $request->content_front ?? $data->content_front,
            'content_back'          => $request->content_back ?? $data->content_back,
            'text_element_front'    => $request->text_element_front ?? $data->text_element_front,
            'text_element_back'     => $request->text_element_back ?? $data->text_element_back,
            'is_active'             => $request->is_active ?? $data->is_active,
        ];
        return $payload;   
    }
    

    function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');    
    }
    
    function updatedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');    
    }
    
    function deletedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');    
    }

}
