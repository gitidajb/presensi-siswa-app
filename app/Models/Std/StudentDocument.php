<?php

namespace App\Models\Std;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    use SoftDeletes;

    protected $table = 'std_student_documents';

    protected $fillable = [
        'student_id','document_type','document_number','status','file_path',
        'file_name','mime_type','file_size','verified_at','verified_by',
        'notes','created_by','updated_by','deleted_by',
    ];

    protected $appends = ['file_url'];

    protected $casts = [
        'file_size' => 'integer',
        'verified_at' => 'datetime',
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

    /** URL file dokumen (mengikuti disk media: lokal atau Google Drive). Kosong bila belum ada file. */
    public function getFileUrlAttribute(): ?string
    {
        return app(\App\Services\Core\ImageUploadService::class)->url($this->file_path, null);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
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
}