<?php

namespace App\Models\Ppdb;

use App\Models\Sys\SchoolInstitution;
use App\Models\User;
use App\Services\Core\ImageUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan umum halaman publik /pendaftaran (key & value).
 */
class Setting extends Model
{
    public const KEY_HERO_TITLE = 'hero_title';
    public const KEY_HERO_LEAD  = 'hero_lead';
    public const KEY_BROSUR_URL = 'brosur_url';
    public const KEY_HERO_IMAGE = 'hero_image';

    /** Folder upload file pengaturan (di disk media / Google Drive). */
    public const UPLOAD_DIR = 'ppdb/settings';

    /** Sisi terpanjang maksimal foto pengaturan (piksel); foto juga dikompres ke target MEDIA_TARGET_KB. */
    public const IMAGE_MAX_SIDE = 1280;

    /** Key bawaan + nilai default (dipakai halaman publik bila key belum diisi). */
    public const DEFAULTS = [
        self::KEY_HERO_TITLE => 'Membuka Gerbang Menuju *Generasi Emas* & Masa Depan *Gemilang*',
        self::KEY_HERO_LEAD  => 'Pendaftaran penerimaan peserta didik baru tahun ajaran 2026/2027. Kami menghadirkan ekosistem pendidikan berstandar global, pembentukan integritas budi pekerti luhur, dan sarana prestasi terintegrasi.',
        self::KEY_BROSUR_URL => 'assets/brosur-ppdb.pdf',
        self::KEY_HERO_IMAGE => 'assets/img/hero.png',
    ];

    /** Keterangan singkat per key bawaan (ditampilkan sebagai petunjuk di form). */
    public const HINTS = [
        self::KEY_HERO_TITLE => 'Judul utama. Apit kata dengan tanda * untuk diberi warna, contoh: *Generasi Emas*.',
        self::KEY_HERO_LEAD  => 'Paragraf pengantar di bawah judul.',
        self::KEY_BROSUR_URL => 'Link download brosur (URL lengkap) atau upload file PDF. Ganti setiap tahun ajaran.',
        self::KEY_HERO_IMAGE => 'Foto hero (PNG/JPG/WEBP). Ganti setiap tahun ajaran.',
    ];

    protected $table = 'ppdb_settings';

    protected $fillable = [
        'school_institution_id',
        'key',
        'value',
        'created_by',
        'updated_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope('school_institution', function (Builder $builder) {
            if (session()->has('lembaga') && session('lembaga')['id']) {
                $builder->where('ppdb_settings.school_institution_id', session('lembaga')['id']);
            }
        });

        static::creating(function ($model) {
            $model->created_by = auth()->id() ?? 1;
        });
        static::updating(function ($model) {
            $model->updated_by = auth()->id() ?? 1;
        });
    }

    /** Semua pengaturan lembaga sebagai [key => value], dilengkapi default untuk key yang kosong. */
    public static function allForInstitution(?int $institutionId): array
    {
        $rows = static::withoutGlobalScopes()
            ->where('school_institution_id', $institutionId)
            ->pluck('value', 'key')
            ->all();

        $result = self::DEFAULTS;
        foreach ($rows as $key => $value) {
            if ($value !== null && trim((string) $value) !== '') {
                $result[$key] = $value;
            } elseif (array_key_exists($key, self::DEFAULTS)) {
                // nilai sengaja dikosongkan: jangan pakai default (mis. brosur dinonaktifkan)
                $result[$key] = '';
            }
        }

        return $result;
    }

    /** Ubah nilai tersimpan (URL / path upload / path aset publik) menjadi URL yang bisa dipakai di <a>/<img>. */
    public static function resolveUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $value)) {
            return $value;
        }
        if (self::isUploaded($value)) {
            // file hasil upload: mengikuti MEDIA_DISK (lokal / Google Drive / S3)
            return app(ImageUploadService::class)->url($value, null);
        }

        return asset(ltrim($value, '/'));
    }

    /** True bila nilai berupa file hasil upload pengaturan ("ppdb/settings/..." atau "gdrive:<id>"), bukan URL / aset bawaan. */
    public static function isUploaded(?string $value): bool
    {
        $value = trim((string) $value);

        return str_starts_with($value, self::UPLOAD_DIR . '/') || str_starts_with($value, ImageUploadService::DRIVE_PREFIX);
    }

    /** True bila key ini berisi gambar (hero_image dkk.), sehingga hanya menerima upload foto. */
    public static function isImageKey(?string $key): bool
    {
        return $key === self::KEY_HERO_IMAGE || str_ends_with((string) $key, '_image');
    }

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
}