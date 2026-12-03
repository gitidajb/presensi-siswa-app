<?php

namespace App\Models\Ppdb;

use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu Verifikasi',
        'verified' => 'Terverifikasi',
        'rejected' => 'Ditolak',
    ];

    protected $table = 'ppdb_applicants';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
        'distance_to_school_km' => 'decimal:2',
        'height_cm' => 'integer',
        'weight_kg' => 'integer',
        'head_circumference_cm' => 'integer',
        'travel_hours' => 'integer',
        'travel_minutes' => 'integer',
        'siblings_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('ppdb_applicants.school_institution_id', session('lembaga')['id']);
            }
        });
    }

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'major_id');
    }

    public function registrationSchedule()
    {
        return $this->belongsTo(RegistrationSchedule::class, 'registration_schedule_id');
    }

    public function documents()
    {
        return $this->hasMany(ApplicantDocument::class, 'applicant_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getGenderLabelAttribute(): string
    {
        return $this->gender === 'L' ? 'Laki-laki' : 'Perempuan';
    }
}