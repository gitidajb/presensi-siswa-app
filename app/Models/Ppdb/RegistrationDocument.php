<?php

namespace App\Models\Ppdb;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RegistrationDocument extends Model
{
    use SoftDeletes;

    public const TYPE_REQUIRED = 1;
    public const TYPE_OPTIONAL = 0;

    public const TYPES = [
        self::TYPE_REQUIRED => 'Wajib',
        self::TYPE_OPTIONAL => 'Opsional',
    ];

    // Ekstensi file yang boleh dipilih admin untuk tiap dokumen
    public const EXTENSIONS = [
        'pdf'  => 'PDF',
        'jpg'  => 'JPG',
        'jpeg' => 'JPEG',
        'png'  => 'PNG',
    ];

    protected $table = 'ppdb_registration_documents';

    protected $fillable = [
        'school_institution_id',
        'name',
        'description',
        'is_required',
        'allowed_extensions',
        'max_size_kb',
        'sort_order',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_required'        => 'boolean',
        'is_active'          => 'boolean',
        'allowed_extensions' => 'array',
        'max_size_kb'        => 'integer',
        'sort_order'         => 'integer',
    ];

    protected static function booted()
    {
        // Global scope: filter by school_institution_id (berdasarkan session)
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('ppdb_registration_documents.school_institution_id', session('lembaga')['id']);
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
        $payload['school_institution_id'] = $request->school_institution_id ?? lembaga()->id;
        $payload['name']               = $request->name;
        $payload['description']        = $request->description;
        $payload['is_required']        = (bool) ($request->is_required ?? true);
        $payload['allowed_extensions'] = array_values($request->allowed_extensions ?? ['pdf']);
        $payload['max_size_kb']        = (int) ($request->max_size_kb ?? 2048);
        $payload['sort_order']         = (int) ($request->sort_order ?? 0);
        $payload['is_active']          = (bool) ($request->is_active ?? true);

        return $payload;
    }

    public function rawPayloadUpdate($request, $data)
    {
        $payload['school_institution_id'] = $request->school_institution_id ?? $data->school_institution_id;
        $payload['name']               = $request->has('name') ? $request->name : $data->name;
        $payload['description']        = $request->has('description') ? $request->description : $data->description;
        $payload['is_required']        = $request->has('is_required') ? (bool) $request->is_required : $data->is_required;
        $payload['allowed_extensions'] = $request->has('allowed_extensions') ? array_values($request->allowed_extensions) : $data->allowed_extensions;
        $payload['max_size_kb']        = $request->has('max_size_kb') ? (int) $request->max_size_kb : $data->max_size_kb;
        $payload['sort_order']         = $request->has('sort_order') ? (int) $request->sort_order : $data->sort_order;
        $payload['is_active']          = $request->has('is_active') ? (bool) $request->is_active : $data->is_active;

        return $payload;
    }

    // ---------- Scopes ----------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('ppdb_registration_documents.is_active', true);
    }

    // Dokumen wajib diunggah pendaftar
    public function scopeRequired(Builder $query): Builder
    {
        return $query->where('ppdb_registration_documents.is_required', true);
    }

    // Dokumen opsional (boleh tidak diunggah)
    public function scopeOptional(Builder $query): Builder
    {
        return $query->where('ppdb_registration_documents.is_required', false);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('ppdb_registration_documents.sort_order')
            ->orderBy('ppdb_registration_documents.id');
    }

    // ---------- Helpers ----------

    // Aturan validasi file upload untuk dokumen ini (dipakai form pendaftar nanti)
    public function uploadRules(): array
    {
        return [
            $this->is_required ? 'required' : 'nullable',
            'file',
            'mimes:' . implode(',', $this->allowed_extensions ?? ['pdf']),
            'max:' . $this->max_size_kb,
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[(int) $this->is_required] ?? '-';
    }

    // ---------- Relations ----------

    public function schoolInstitution()
    {
        return $this->belongsTo(SchoolInstitution::class, 'school_institution_id');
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
