<?php

namespace App\Models\Std;

use App\Models\Edu\Personnel;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;


class StdClass extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'school_institution_id',
        'code',
        'sort_order',
        'name',
        'description',
        'is_active',
        'personnel_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order'      => 'integer',
    ];

    protected static function booted()
    {
        // 🔹 Global scope untuk filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('school_institution_id', session('lembaga')['id']);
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
        $schoolId = $request->school_institution_id ?? lembaga()->id;

        $payload['school_institution_id'] = $schoolId;
        $payload['code']                  = strtoupper(trim($request->code));
        // Kolom sort_order NOT NULL (default 1) dan unik per lembaga: bila kosong, ambil urutan berikutnya.
        $payload['sort_order']                  = $request->filled('sort_order')
            ? (int) $request->sort_order
            : ((int) static::withoutGlobalScopes()->withTrashed()->where('school_institution_id', $schoolId)->max('sort_order') + 1);
        $payload['name']                  = trim($request->name);
        $payload['description']           = $request->description;
        $payload['personnel_id']          = $request->filled('personnel_id') ? (int) $request->personnel_id : null;
        $payload['is_active']             = $request->boolean('is_active');

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $data->school_institution_id;
        $payload['code']                  = $request->filled('code') ? strtoupper(trim($request->code)) : $data->code;
        $payload['sort_order']                  = $request->filled('sort_order') ? (int) $request->sort_order : $data->sort_order;
        $payload['name']                  = $request->filled('name') ? trim($request->name) : $data->name;
        $payload['description']           = $request->has('description') ? $request->description : $data->description;
        // Wali kelas dikosongkan bila dropdown dikosongkan.
        $payload['personnel_id']          = $request->has('personnel_id')
            ? ($request->filled('personnel_id') ? (int) $request->personnel_id : null)
            : $data->personnel_id;
        // Checkbox yang tidak dicentang tidak terkirim, jadi dianggap nonaktif.
        $payload['is_active']             = $request->boolean('is_active');

        return $payload;
    }

    // Relations
    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    public function homeroomTeacher()
    {
        return $this->belongsTo(Personnel::class, 'personnel_id');
    }

    public function classrooms()
    {
        return $this->hasMany(StudentClassroom::class, 'class_id');
    }

    /** Siswa yang pernah/sedang terdaftar di kelas ini, lewat std_student_classrooms. */
    public function students()
    {
        return $this->hasManyThrough(Student::class, StudentClassroom::class, 'class_id', 'id', 'id', 'student_id');
    }

    /**
     * Tambahkan kolom active_students_count: jumlah siswa (distinct) yang terdaftar
     * di kelas ini (std_student_classrooms) pada tahun ajaran aktif.
     */
    public function scopeWithActiveStudentsCount(Builder $query, $academicYearId = null): Builder
    {
        $academicYearId = $academicYearId ?? \App\Models\Sys\AcademicYear::where('status', 'Active')->orderByDesc('id')->value('id');

        // Subquery langsung (bukan withCount) supaya kelas tanpa siswa pasti menghasilkan 0, bukan error/null.
        $sub = StudentClassroom::query()
            ->selectRaw('count(distinct std_student_classrooms.student_id)')
            ->whereColumn('std_student_classrooms.class_id', 'std_classes.id')
            ->when($academicYearId, fn($q) => $q->where('std_student_classrooms.academic_year_id', $academicYearId), fn($q) => $q->whereRaw('1 = 0'));

        return $query->addSelect(['active_students_count' => $sub]);
    }
    
    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');
    }
}