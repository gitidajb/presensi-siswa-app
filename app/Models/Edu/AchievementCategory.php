<?php
namespace App\Models\Edu;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AchievementCategory extends Model
{
    use SoftDeletes;

    protected $table = 'edu_achievement_categories';

    protected $fillable = [
        'school_institution_id',
        'achievement_severity_id',
        'code',
        'name',
        'point',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('edu_achievement_categories.school_institution_id', session('lembaga')['id']);
            }
        });
    }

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
        return [
            'school_institution_id' => $request->school_institution_id ?? lembaga()->id,
            'achievement_severity_id' => $request->achievement_severity_id,
            'code' => $request->code,
            'name' => $request->name,
            'point' => $request->point,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    public function rawPayloadUpdate($request, $data)
    {
        return [
            'school_institution_id' => $request->school_institution_id ?? $data->school_institution_id,
            'achievement_severity_id' => $request->has('achievement_severity_id') ? $request->achievement_severity_id : $data->achievement_severity_id,
            'code' => $request->has('code') ? $request->code : $data->code,
            'name' => $request->has('name') ? $request->name : $data->name,
            'point' => $request->has('point') ? $request->point : $data->point,
            'description' => $request->has('description') ? $request->description : $data->description,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    // Relations

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function achievementSeverity()
    {
        return $this->belongsTo(AchievementSeverity::class, 'achievement_severity_id');
    }

    public function achievements()
    {
        return $this->hasMany(StudentAchievement::class, 'category_id');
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
