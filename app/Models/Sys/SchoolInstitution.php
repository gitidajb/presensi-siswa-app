<?php

namespace App\Models\Sys;

use App\Models\Core\Role;
use App\Models\Edu\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolInstitution extends Model
{
    use SoftDeletes;

    protected $table = 'sys_school_institutions';

    protected $fillable = [
        'name',
        'slogan',
        'school_level_id',
        'principal_name',
        'logo',
        'phone_number',
        'email',
        'background',
        'text_color',
        'snapshot',
        'status',
        'created_by',
        'updated_by',
        'deleted_by'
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
        $payload['name'] = $request->name;
        $payload['slogan'] = $request->slogan;
        $payload['school_level_id'] = $request->school_level_id;
        $payload['principal_name'] = $request->principal_name;
        $payload['logo'] = $request->logo;
        $payload['phone_number'] = $request->phone_number;
        $payload['email'] = $request->email;
        $payload['background'] = $request->background;
        $payload['text_color'] = $request->text_color;
        $payload['snapshot'] = $request->snapshot ?? false;
        $payload['status'] = $request->status;

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['name'] = $request->name ?? $data->name;
        $payload['slogan'] = $request->slogan ?? $data->slogan;
        $payload['school_level_id'] = $request->school_level_id ?? $data->school_level_id;
        $payload['principal_name'] = $request->principal_name ?? $data->principal_name;
        $payload['logo'] = $request->logo ?? $data->logo;
        $payload['phone_number'] = $request->phone_number ?? $data->phone_number;
        $payload['email'] = $request->email ?? $data->email;
        $payload['background'] = $request->background ?? $data->background;
        $payload['text_color'] = $request->text_color ?? $data->text_color;
        $payload['snapshot'] = $request->snapshot ?? $data->snapshot;
        $payload['status'] = $request->status ?? $data->status;

        return $payload;
    }


    function divisions()
    {
        return $this->hasMany(Role::class, 'school_institution_id');    
    }

    function subjects()
    {
        return $this->hasMany(Subject::class, 'school_institution_id');        
    }

    public function users()
    {
        return $this->hasMany(User::class, 'school_institution_id');
    }

    public function schoolLevel()
    {
        return $this->belongsTo(SchoolLevel::class, 'school_level_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
