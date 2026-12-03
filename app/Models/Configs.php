<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configs extends Model
{
    use HasFactory;
    protected $table = 'edu_configs';

    protected $fillable = [
        'key',
        'school_institution_id',
        'type',
        'value',
    ];

    function rawPayloadInsert($request)
    {
        $payload['value']   = $request->value;
        return $payload;
    }

    function rawPayloadUpdate($request, $find)
    {
        $payload['key']                = $request->key ?? $find->key;
        if ($request->key == 'app_color') {
            $payload['value']           = $request->value ?? '255 255 255';
        } else {
            $payload['value']           = $request->value ?? $find->value;
        }

        if ($request->key == 'app_bg_color') {
            $payload['value']           = $request->value ?? '19 162 190';
        } else {
            $payload['value']           = $request->value ?? $find->value;
        }

        if ($request->key  == 'app_logo'
        || $request->key   == 'app_logo_lg'
        || $request->key   == 'app_favicon'
        || $request->key   == 'app_foto_kepsek'
        || $request->key   == 'app_loader') {
            if ($request->hasFile('value')) {
                // $path = $this->photos->upload($request->file('value'), 'setting/'.$request->key, $request->key);
                // $payload['value'] = $path;
                $files = $request->file('value');
                $path = $files->store('img/'.$request->key, 'public');
                $payload['value'] = $path;
            }
        }
        return $payload;
    }

}
