<?php

namespace App\Models\Sys;

use App\Models\Std\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicYear extends Model
{
    use SoftDeletes;

    protected $table = 'sys_academic_years';

    protected $fillable = [
        'code',
        'name',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
        static::deleting(function ($model) {
            $model->deleted_by = auth()->id() ?? 1;
        });
    }

    public function rawPayloadInsert($request)
    {
        $payload['code']   = $request->code;
        $payload['name']   = $request->name;
        $payload['status'] = $request->status ? 'Active' : 'Inactive';

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['code']   = $request->code ?? $data->code;
        $payload['name']   = $request->name ?? $data->name;
        // Tahun ajaran aktif tidak bisa dinonaktifkan langsung,
        // cukup aktifkan tahun ajaran lain.
        $payload['status'] = $request->status ? 'Active' : $data->status;

        return $payload;
    }

    // Relations
    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'academic_year_id');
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
