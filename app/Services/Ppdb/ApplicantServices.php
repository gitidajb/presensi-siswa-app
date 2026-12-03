<?php

namespace App\Services\Ppdb;

use App\Helpers\ResponderHelper;
use App\Http\Requests\Ppdb\ApplicantRegistrationRequest;
use App\Models\Ppdb\Applicant;
use App\Models\Ppdb\ApplicantDocument;
use App\Models\Ppdb\Jurusan;
use App\Models\Ppdb\RegistrationDocument;
use App\Models\Ppdb\RegistrationSchedule;
use App\Models\Ppdb\Setting;
use App\Models\Std\Student;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicantServices
{
    use ResponderHelper;

    /** Disk privat: berkas KK/akta tidak boleh bisa diakses lewat URL publik. */
    public const DOCUMENT_DISK = 'local';

    protected $model;

    public function __construct()
    {
        $this->model = new Applicant();
    }

    public function index()
    {
        return $this->model->with(['jurusan', 'registrationSchedule'])->latest()->get();
    }

    /**
     * Detail pendaftar, siap di-serialize ke JSON untuk modal.
     * Berisi daftar dokumen yang diunggah (beserta URL lihat/unduh) dan dokumen wajib yang belum diunggah.
     */
    public function detail(string $id)
    {
        $applicant = $this->model
            ->with(['jurusan', 'registrationSchedule', 'documents.registrationDocument'])
            ->findOrFail($id)
            ->append(['status_label', 'gender_label']);

        $disk = Storage::disk(self::DOCUMENT_DISK);

        $documents = $applicant->documents->map(function (ApplicantDocument $d) use ($applicant, $disk) {
            $url = route('ppdb.applicant.document', [$applicant->id, $d->id]);

            return [
                'id' => $d->id,
                'name' => $d->name,
                'original_name' => $d->original_name,
                'mime_type' => $d->mime_type,
                'size' => $d->size,
                'is_required' => (bool) optional($d->registrationDocument)->is_required,
                'uploaded_at' => optional($d->created_at)->toIso8601String(),
                'exists' => (bool) $d->file_path && $disk->exists($d->file_path),
                'view_url' => $url,
                'download_url' => $url . '?download=1',
            ];
        })->values();

        // Dokumen wajib yang belum diunggah pendaftar
        $missing = RegistrationDocument::active()
            ->required()
            ->where('ppdb_registration_documents.school_institution_id', $applicant->school_institution_id)
            ->whereNotIn('ppdb_registration_documents.id', $applicant->documents->pluck('registration_document_id')->filter())
            ->ordered()
            ->pluck('name')
            ->values();

        $data = $applicant->toArray();
        $data['documents'] = $documents;
        $data['missing_documents'] = $missing;

        return $data;
    }

    /**
     * Kirim berkas pendaftar dari disk privat (tampil di browser, atau diunduh bila $download = true).
     * Pendaftar dicari lewat model ber-global-scope lembaga, jadi berkas lembaga lain tidak bisa dibuka.
     */
    public function streamDocument(string $id, string $documentId, bool $download = false)
    {
        $applicant = $this->model->findOrFail($id);
        $doc = $applicant->documents()->findOrFail($documentId);
        $disk = Storage::disk(self::DOCUMENT_DISK);

        abort_unless($doc->file_path && $disk->exists($doc->file_path), 404, 'Berkas tidak ditemukan.');

        $name = $doc->original_name ?: basename($doc->file_path);
        // Gunakan MIME hasil deteksi server, bukan MIME kiriman klien
        $headers = [
            'Content-Type' => $disk->mimeType($doc->file_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return $download
            ? $disk->download($doc->file_path, $name, $headers)
            : $disk->response($doc->file_path, $name, $headers);
    }

    /**
     * Ubah status pendaftaran (verified / rejected) beserta catatan admin.
     */
    public function updateStatus(string $id, string $status, ?string $note = null)
    {
        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);

            if ($find->status === $status) {
                DB::rollBack();
                return $this->responseFailed('Pendaftaran ini sudah berstatus "' . Applicant::STATUSES[$status] . '".', 422);
            }

            $find->update([
                'status' => $status,
                'admin_notes' => filled($note) ? trim($note) : null,
            ]);

            $message = 'Pendaftaran berhasil ditolak.';

            // Diterima -> masukkan data pendaftar ke tabel siswa (std_students)
            if ($status === 'verified') {
                $message = $this->insertToStudent($find)
                    ? 'Pendaftaran berhasil diterima dan data sudah dimasukkan ke data siswa.'
                    : 'Pendaftaran berhasil diterima. Data siswa dengan NIK yang sama sudah ada, jadi tidak dibuat ulang.';
            }

            DB::commit();

            return $this->responseSuccess(200, $message, $find);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return $this->responseFailed('Data pendaftar tidak ditemukan.', 404);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    // =====================================================================
    //  PENDAFTARAN PUBLIK
    // =====================================================================

    /**
     * Data untuk halaman /pendaftaran: jurusan aktif, jadwal berjalan, dokumen persyaratan.
     */
    public function registrationContext(): array
    {
        $institutionId = optional(lembaga())->id;

        $jurusans = Jurusan::active()
            ->where('sys_majors.school_institution_id', $institutionId)
            ->orderBy('name')
            ->get();

        $schedules = RegistrationSchedule::running()
            ->where('ppdb_registration_schedules.school_institution_id', $institutionId)
            ->orderBy('start_date')
            ->get();

        $documents = RegistrationDocument::active()
            ->where('ppdb_registration_documents.school_institution_id', $institutionId)
            ->ordered()
            ->get();

        // Jadwal terdekat yang sudah berstatus Dibuka tetapi tanggal mulainya belum tiba (untuk countdown)
        $upcomingSchedule = RegistrationSchedule::open()
            ->where('ppdb_registration_schedules.school_institution_id', $institutionId)
            ->whereDate('ppdb_registration_schedules.start_date', '>', now()->toDateString())
            ->orderBy('start_date')
            ->first();

        return [
            'settings' => Setting::allForInstitution($institutionId),
            'jurusans' => $jurusans,
            'registrationSchedules' => $schedules,
            'activeSchedule' => $schedules->first(),
            'upcomingSchedule' => $upcomingSchedule,
            'registrationOpen' => $schedules->isNotEmpty(),
            'documents' => $documents,
        ];
    }

    /**
     * Simpan pendaftaran baru beserta berkas. Mengembalikan Applicant (berisi token).
     *
     * @throws \DomainException untuk pesan yang aman ditampilkan ke pendaftar
     */
    public function register(ApplicantRegistrationRequest $request): Applicant
    {
        $institutionId = optional(lembaga())->id;

        if (!$institutionId) {
            throw new \DomainException('Data lembaga belum tersedia. Silakan hubungi panitia PPDB.');
        }

        $storedPaths = [];

        try {
            DB::beginTransaction();

            // Jadwal: pakai pilihan pendaftar jika masih berjalan, selain itu jadwal berjalan pertama.
            $scheduleId = $request->input('registration_schedule_id');

            $schedule = RegistrationSchedule::running()
                ->where('ppdb_registration_schedules.school_institution_id', $institutionId)
                ->when($scheduleId, fn ($q) => $q->where('ppdb_registration_schedules.id', $scheduleId))
                ->orderBy('start_date')
                ->lockForUpdate()
                ->first();

            if (!$schedule) {
                throw new \DomainException('Pendaftaran belum dibuka atau jadwal yang dipilih sudah ditutup.');
            }

            $payload = Arr::except($request->validated(), ['documents', 'pernyataan', 'registration_schedule_id']);
            $payload['school_institution_id'] = $institutionId;
            $payload['registration_schedule_id'] = $schedule->id;
            $payload['token'] = $this->generateToken();
            $payload['status'] = 'pending';

            $applicant = Applicant::create($payload);

            foreach ($request->activeDocuments() as $doc) {
                $key = 'documents.' . $doc->id;

                if (!$request->hasFile($key)) {
                    continue;
                }

                $file = $request->file($key);
                $path = $file->store('ppdb/applicants/' . $applicant->id, self::DOCUMENT_DISK);
                $storedPaths[] = $path;

                ApplicantDocument::create([
                    'applicant_id' => $applicant->id,
                    'registration_document_id' => $doc->id,
                    'name' => $doc->name,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            DB::commit();

            return $applicant;
        } catch (\Throwable $th) {
            DB::rollBack();

            // Bersihkan berkas yang sudah terlanjur tersimpan
            if ($storedPaths) {
                Storage::disk(self::DOCUMENT_DISK)->delete($storedPaths);
            }

            throw $th;
        }
    }

    /**
     * Cek status pendaftaran berdasarkan token register.
     */
    public function findByToken(string $token): ?Applicant
    {
        $token = strtoupper(preg_replace('/\s+/', '', $token));

        if ($token === '') {
            return null;
        }

        return Applicant::with(['jurusan', 'registrationSchedule', 'documents'])
            ->where('token', $token)
            ->first();
    }

    /**
     * Token unik, mis. PPDB-7K3QX9MA (tanpa karakter yang mudah tertukar: 0/O, 1/I).
     */
    protected function generateToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $token = 'PPDB-' . $code;
        } while (Applicant::withoutGlobalScopes()->where('token', $token)->exists());

        return $token;
    }


    protected function insertToStudent(Applicant $a): bool
    {
        $exists = Student::withTrashed()
            ->where('school_institution_id', $a->school_institution_id)
            ->where('nik', $a->nik)
            ->exists();

        if ($exists) {
            return false;
        }

        $filled = fn($v) => $v !== null && $v !== '';
        $travelTime = collect([
            $a->travel_hours ? $a->travel_hours . ' jam' : null,
            $a->travel_minutes ? $a->travel_minutes . ' menit' : null,
        ])->filter()->implode(' ');

        $student = Student::create([
            'school_institution_id' => $a->school_institution_id,
            'name' => $a->full_name,
            'gender' => $a->gender,
            'nik' => $a->nik,
            'birth_place' => $a->birth_place,
            'birth_date' => $a->birth_date,
            'religion' => $a->religion,
            'mobile' => $a->phone_number,
            'email' => $a->email,
            'birth_certificate_number' => $a->birth_certificate_number,
            'family_card_number' => $a->family_card_number,
            'skhun_number' => $a->skhun_number,
            'exam_participant_number' => $a->exam_number,
            'diploma_number' => $a->diploma_number,
            'kip_number' => $a->kip_number,
            'kks_number' => $a->kks_number,
            'is_kip_recipient' => $filled($a->kip_number) ? true : null,
            'siblings_count' => $a->siblings_count,
            'distance_to_school_km' => $a->distance_to_school_km,
            'travel_time' => $travelTime ?: null,
            'status' => 'Aktif',
            'actived_at' => now(),
            'registration_number' => $a->token,
            'notes' => $this->studentNotes($a),
        ]);

        // address
        $student->addresses()->create([
            'address_type' => 'domicile',
            'address' => $a->address,
            'rt' => $a->rt,
            'rw' => $a->rw,
            'hamlet' => $a->hamlet,
            'village' => $a->village,
            'district' => $a->district,
            'postal_code' => $a->postal_code,
            'is_primary' => true,
        ]);

        // orang tua / wali
        $parents = ['father' => 'ayah', 'mother' => 'ibu', 'guardian' => 'wali'];
        foreach ($parents as $relationship => $prefix) {
            if (!$filled($a->{$prefix . '_nama'})) {
                continue;
            }

            $student->parents()->create([
                'relationship' => $relationship,
                'name' => $a->{$prefix . '_nama'},
                'nik' => $a->{$prefix . '_nik'},
                'birth_year' => $filled($a->{$prefix . '_tahun_lahir'}) ? (int) $a->{$prefix . '_tahun_lahir'} : null,
                'education' => $a->{$prefix . '_pendidikan'},
                'occupation' => $a->{$prefix . '_pekerjaan'},
                'income' => $a->{$prefix . '_penghasilan'},
            ]);
        }

        // asal sekolah
        $student->educations()->create([
            'school_name' => $a->previous_school_name,
            'skhun_number' => $a->skhun_number,
        ]);

        // data fisik
        $student->measurements()->create([
            'height_cm' => $a->height_cm,
            'weight_kg' => $a->weight_kg,
            'head_circumference_cm' => $a->head_circumference_cm,
            'measurement_date' => now()->toDateString(),
        ]);

        // transportasi
        $student->transportations()->create([
            'distance_to_school_km' => $a->distance_to_school_km,
            'travel_time' => $travelTime ?: null,
        ]);

        // bantuan (KIP/KKS; PKH dicatat di notes karena tidak punya kolom sendiri)
        if ($filled($a->kip_number) || $filled($a->kks_number) || $filled($a->pkh_number)) {
            $student->assistances()->create([
                'is_kip_recipient' => $filled($a->kip_number) ? true : null,
                'kip_number' => $a->kip_number,
                'kks_number' => $a->kks_number,
                'notes' => $filled($a->pkh_number) ? 'No. PKH: ' . $a->pkh_number : null,
            ]);
        }

        // rombel / enrollment saat ini (kelas & tahun ajaran diisi saat penempatan kelas)
        $student->enrollments()->create([
            'school_institution_id' => $a->school_institution_id,
            'is_current' => true,
            'status' => 'Aktif',
            'enrolled_at' => now()->toDateString(),
            'notes' => 'Diterima dari PPDB.',
        ]);

        // dokumen persyaratan (ppdb_applicant_documents -> std_student_documents)
        $this->copyDocuments($a, $student);

        // data pendaftaran
        $student->registrations()->create([
            'school_institution_id' => $a->school_institution_id,
            'registration_number' => $a->token,
            'registration_date' => optional($a->created_at)->toDateString(),
            'major_choice_1' => optional($a->jurusan)->name,
            'notes' => $a->admin_notes,
        ]);

        return true;
    }

    /** Catatan siswa: asal PPDB + data prestasi (tabel prestasi siswa butuh kategori, jadi dicatat sebagai teks). */
    protected function studentNotes(Applicant $a): string
    {
        $notes = ['Berasal dari PPDB (pendaftar #' . $a->id . ', token ' . ($a->token ?: '-') . ').'];

        $prestasi = collect([
            'Jenis' => $a->achievement_type,
            'Tingkat' => $a->achievement_level,
            'Nama' => $a->achievement_name,
            'Tahun' => $a->achievement_year,
            'Penyelenggara' => $a->achievement_organizer,
        ])->filter(fn($v) => $v !== null && $v !== '');

        if ($prestasi->isNotEmpty()) {
            $notes[] = 'Prestasi: ' . $prestasi->map(fn($v, $k) => $k . ' ' . $v)->implode(', ') . '.';
        }

        return implode("\n", $notes);
    }

    /**
     * Salin berkas pendaftar (disk privat) ke folder dokumen siswa (disk public, sama seperti
     * upload dokumen di modul siswa agar link di detail siswa berfungsi) dan catat di std_student_documents.
     */
    protected function copyDocuments(Applicant $a, Student $student): void
    {
        $source = Storage::disk(self::DOCUMENT_DISK);
        $target = Storage::disk('public');

        foreach ($a->documents()->get() as $doc) {
            $lower = mb_strtolower((string) $doc->name);
            $number = match (true) {
                str_contains($lower, 'kartu keluarga') || preg_match('/\bkk\b/', $lower) === 1 => $a->family_card_number,
                str_contains($lower, 'akta') => $a->birth_certificate_number,
                str_contains($lower, 'ijazah') || str_contains($lower, 'skl') => $a->diploma_number,
                str_contains($lower, 'kip') || str_contains($lower, 'kks') || str_contains($lower, 'pkh') => $a->kip_number ?: ($a->kks_number ?: $a->pkh_number),
                default => null,
            };

            $data = [
                'document_type' => $doc->name,
                'document_number' => $number,
                'status' => 'Terverifikasi',
                'file_name' => $doc->original_name,
                'mime_type' => $doc->mime_type,
                'file_size' => $doc->size,
                'verified_at' => now(),
                'verified_by' => auth()->id(),
                'notes' => 'Diunggah saat pendaftaran PPDB.',
                'created_by' => auth()->id(),
            ];

            if ($doc->file_path && $source->exists($doc->file_path)) {
                $path = 'students/documents/' . $student->id . '/' . basename($doc->file_path);
                $target->put($path, $source->readStream($doc->file_path));
                $data['file_path'] = $path;
            } else {
                $data['notes'] .= ' (file asli tidak ditemukan saat disalin)';
            }

            $student->documents()->create($data);
        }
    }
}