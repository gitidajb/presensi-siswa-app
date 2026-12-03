<?php

namespace App\Models\Std;

use App\Models\Core\Attendance;
use App\Models\Core\AttendanceStudentSnapshot;
use App\Models\Core\Person;
use App\Models\Edu\StudentPoint;
use App\Models\Ppdb\Jurusan;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use SoftDeletes;

    protected $table = 'std_students';

    protected $appends = ['avatar_url'];

    protected $fillable = [
        'school_institution_id',
        'major_id',
        'name',
        'gender',
        'nisn',
        'nik',
        'nipd',
        'registration_number',
        'birth_place',
        'birth_date',
        'religion',
        'phone',
        'mobile',
        'email',
        'living_arrangement',
        'transportation',
        'skhun_number',
        'exam_participant_number',
        'diploma_number',
        'special_needs',
        'kip_number',
        'kip_name',
        'kks_number',
        'kps_number',
        'is_kip_recipient',
        'is_kps_recipient',
        'is_pip_eligible',
        'pip_eligibility_reason',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'birth_certificate_number',
        'family_card_number',
        'birth_order',
        'siblings_description',
        'siblings_count',
        'latitude',
        'longitude',
        'distance_to_school_km',
        'travel_time',
        'status',
        'avatar',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
        'actived_at',
        'inactived_at',
        'mutated_at',
        'graduated_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_kip_recipient' => 'boolean',
        'is_kps_recipient' => 'boolean',
        'is_pip_eligible' => 'boolean',
        'birth_order' => 'integer',
        'siblings_count' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'distance_to_school_km' => 'decimal:2',
        'actived_at' => 'datetime',
        'inactived_at' => 'datetime',
        'mutated_at' => 'datetime',
        'graduated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->created_by ??= auth()->id();
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->id();
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->id();
            $model->saveQuietly();
        });
    }

    public function code()
    {
        return $this->belongsTo(Person::class, 'id', 'referenceable_id')->where('referenceable_type', 'App\Models\Std\Student');
    }

    public function latestPoint()
    {
        // Menggunakan hasOne, bukan hasMany
        return $this->hasOne(StudentPoint::class, 'student_id')->latestOfMany();
    }

    public function morpCode()
    {
        return $this->morphOne(Person::class, 'referenceable');
    }

    /** Snapshot data siswa pada tiap absensi (core_attendance_student_snapshots). */
    public function attendanceSnapshots(): HasMany
    {
        return $this->hasMany(AttendanceStudentSnapshot::class, 'student_id');
    }

    /**
     * Absensi siswa, dihubungkan lewat snapshot siswa:
     * std_students -> core_attendance_student_snapshots.student_id
     *              -> core_attendances.attendance_student_snapshot_id
     * Kolom yang namanya sama di kedua tabel (mis. status) harus diberi prefix core_attendances.
     */
    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(
            Attendance::class,
            AttendanceStudentSnapshot::class,
            'student_id',                       // FK di snapshot -> students.id
            'attendance_student_snapshot_id',   // FK di core_attendances -> snapshot.id
            'id',
            'id'
        );
    }

    public function schoolInstitution(): BelongsTo
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
    }

    /**
     * Jurusan / vocation siswa (sys_majors).
     * withTrashed: jurusan yang sudah dihapus tetap tampil di kartu & detail siswa lama.
     */
    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'major_id')->withTrashed();
    }

    // relasi ke table std_classrooms yang terakhir
    public function classRoomLatest(): HasOne
    {
        return $this->hasOne(StudentClassroom::class, 'student_id')->latestOfMany();
    }

    /** Kelas siswa saat ini = kelas dari classroom terakhir (classRoomLatest). */
    public function getCurrentClassAttribute(): ?StdClass
    {
        return $this->classRoomLatest?->class;
    }

    public function classRooms(): HasMany
    {
        return $this->hasMany(StudentClassroom::class, 'student_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(StdClass::class, 'class_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(StudentAddress::class, 'student_id');
    }

    public function addressLatest(): HasOne
    {
        return $this->hasOne(StudentAddress::class, 'student_id')->latestOfMany();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(StudentContact::class, 'student_id');
    }

    public function parents(): HasMany
    {
        return $this->hasMany(StudentParent::class, 'student_id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(StudentEducation::class, 'student_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'student_id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(StudentMeasurement::class, 'student_id');
    }

    public function transportations(): HasMany
    {
        return $this->hasMany(StudentTransportation::class, 'student_id');
    }

    public function assistances(): HasMany
    {
        return $this->hasMany(StudentAssistance::class, 'student_id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(StudentBankAccount::class, 'student_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'student_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(StudentRegistration::class, 'student_id');
    }

    public function identifiers(): HasMany
    {
        return $this->hasMany(StudentIdentifier::class, 'student_id');
    }

    /** Riwayat asrama siswa (std_student_boardings), terbaru di atas. */
    public function boardings(): HasMany
    {
        return $this->hasMany(StudentBoarding::class, 'student_id')->orderByDesc('id');
    }

    /** Asrama siswa saat ini = baris terakhir std_student_boardings. */
    public function boardingLatest(): HasOne
    {
        return $this->hasOne(StudentBoarding::class, 'student_id')->latestOfMany();
    }

    public function violations(): HasMany
    {
        return $this->hasMany(\App\Models\Edu\StudentViolation::class, 'student_id');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(\App\Models\Edu\StudentAchievement::class, 'student_id');
    }

    public function spLetters(): HasMany
    {
        return $this->hasMany(\App\Models\Edu\StudentSpLetter::class, 'student_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');
    }

    /** URL foto siswa (mengikuti disk media: lokal atau file server). Foto kosong -> foto bawaan. */
    public function getAvatarUrlAttribute(): string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->avatar);
    }
}