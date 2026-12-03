<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Core\Attendance;
use App\Models\Edu\SpRule;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Edu\StudentSpLetter;
use App\Models\Edu\StudentSpLetterStatus;
use App\Models\Edu\StudentViolation;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Support\StudentSnapshotIdentity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Surat Peringatan (SP) siswa.
 *
 * Alur status:
 *   draft  -> (Terbitkan) -> published -> acknowledged / revoked (dicabut)
 *
 *  Setiap perubahan status dicatat ke timeline (edu_student_sp_letter_statuses) lewat logStatus().
 *  Surat dicabut WAJIB disertai alasan (note), tersimpan di timeline.
 *
 *  - Surat baru SELALU berstatus draft dan belum bernomor.
 *  - Surat revoked tidak dihitung sebagai "sudah ada": bila poin siswa masih memenuhi level SP-nya,
 *    generateDraft() (job terjadwal maupun alur pelanggaran) membuat draf pengganti.
 *  - Snapshot dibuat saat draf dibuat: data siswa + rincian poin pelanggaran pada SEMESTER AKTIF
 *    (mis. Alpa 3x, Terlambat 2x, pelanggaran per kategori) + total poin.
 *  - Nomor surat dibuat otomatis & berurutan saat surat diterbitkan (lihat issue()).
 *
 * Draf dibuat dari 3 sumber, semuanya lewat generateDraft() / store():
 *   1. Modul pelanggaran siswa: saat pelanggaran "selesai" dan poin mencapai level SP.
 *   2. Job terjadwal (GenerateStudentSpLetterJob -> detectAndGenerate()): semua siswa yang poinnya
 *      di semester aktif mencapai level SP.
 *   3. Input manual lewat form Surat Peringatan.
 *
 * Saat SP II (level 2) dan SKET (level 4) diterbitkan, nomor SPEM (Surat Pemanggilan Wali) ikut dibuat otomatis
 * (lihat assignSummons()); SPEM dicetak dari surat SP-nya (StudentSpLetterController::summons()).
 */
class StudentSpLetterServices
{
    use ResponderHelper;

    /** Level SP tertinggi: SKET / Surat Perjanjian (edu_sp_rules.sp_level = 4). */
    public const LEVEL_SKET = 4;

    /**
     * Format nomor surat per level SP. Token: {seq} urutan 3 digit, {roman} bulan romawi, {year} tahun.
     * Level yang tidak terdaftar memakai 'default'. {seq} harus berada paling depan, diikuti "/".
     *   SP1-SP3 : 001/S.Per./920.SMKSMUBA/XI/2026
     *   SKET    : 001/920/S.Ket/SMKMUBA/XI/2026
     * Tiap format punya urutan sendiri per lembaga per bulan.
     */
    public const NUMBER_FORMATS = [
        'default'        => '{seq}/S.Per./920.SMKSMUBA/{roman}/{year}',
        self::LEVEL_SKET => '{seq}/920/S.Ket/SMKMUBA/{roman}/{year}',
    ];

    /**
     * SPEM (Surat Pemanggilan Wali) dibuat otomatis bersamaan dengan terbitnya SP II (level 2) dan SKET (level 4).
     * Nomor SPEM disimpan di kolom summons_number pada surat SP-nya (satu SP = satu SPEM), urutannya terpisah dari SP.
     *   SPEM : 001/S.Pem/920.SMKSMUBA/XI/2026
     */
    public const SUMMONS_LEVELS = [2, self::LEVEL_SKET];

    public const SUMMONS_NUMBER_FORMAT = '{seq}/S.Pem/920.SMKSMUBA/{roman}/{year}';

    /** Isi baku SPEM: jam & tempat pemanggilan (sama dengan template SURAT_PEMANGGILAN_WALI_SISWA.docx). */
    public const SPEM_DEFAULT_TIME  = '07:30';
    public const SPEM_DEFAULT_PLACE = 'SMKS Mambaul Ulum Bata-Bata';

    protected const DAYS   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    protected const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    protected const ROMAN = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

    protected $model;

    public function __construct()
    {
        $this->model = new StudentSpLetter();
    }

    function index()
    {
        return $this->model->all();
    }

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);

            $student = Student::findOrFail($payload['student_id']);
            $rule    = SpRule::findOrFail($payload['sp_rule_id']);

            [$ayId, $semId] = $this->resolvePeriod($payload['academic_year_id'] ?? null, $payload['semester_id'] ?? null);
            $payload['academic_year_id'] = $ayId;
            $payload['semester_id']      = $semId;

            if ($request->hasFile('document')) {
                $payload['document_path'] = $request->file('document')->store('sp-letters', 'public');
            }

            // Surat baru SELALU draf; terbit / batal lewat tombol di detail surat (publish() / revokeDraft()).
            $payload['status']        = 'draft';
            $payload['letter_number'] = null;
            $payload['snapshot']      = $this->encode($this->buildSnapshot(
                $student, $rule, $payload['school_institution_id'], $ayId, $semId, null, 'manual'
            ));

            $insert = $this->model->create($payload);
            $this->logStatus($insert, 'draft', 'Surat dibuat manual.');

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->model->find($id);
    }

    /**
     * Detail surat untuk modal detail: isi diambil dari snapshot yang dibekukan saat draf dibuat,
     * relasi hanya dipakai sebagai cadangan (surat lama tanpa snapshot).
     */
    function show($id)
    {
        $l = $this->model->with(['student', 'spRule', 'academicYear', 'semester', 'createdBy', 'updatedBy', 'statuses.createdBy'])->findOrFail($id);

        $snap = $this->decodeSnapshot($l->snapshot) ?? [];
        $fmt  = fn ($date, $format = 'd/m/Y H:i') => $date ? Carbon::parse($date)->format($format) : null;

        $student = $l->student;
        $rule    = $l->spRule;

        $statusLabels = [
            'draft'        => 'Draf',
            'published'    => 'Diterbitkan',
            'acknowledged' => 'Diterima',
            'revoked'      => 'Dicabut',
        ];

        // Timeline status (terlama -> terbaru); created_by kosong = dibuat sistem (job terjadwal)
        $timeline = $l->statuses->map(fn ($s) => [
            'status'       => $s->status,
            'status_label' => $statusLabels[$s->status] ?? ucfirst((string) $s->status),
            'note'         => $s->note,
            'by'           => $s->created_by ? ($s->createdBy?->name ?? '-') : 'Sistem',
            'at'           => $fmt($s->created_at),
        ])->values()->all();

        $details = data_get($snap, 'point_details', []);

        return [
            'id'            => $l->id,
            'letter_number' => $l->letter_number,
            'status'        => $l->status,
            'status_label'  => $statusLabels[$l->status] ?? ucfirst((string) $l->status),
            'issued_at'     => $fmt($l->issued_at, 'Y-m-d'),
            'reason'        => $l->reason_description ?: data_get($snap, 'letter.reason'),
            'sanction'      => data_get($snap, 'letter.sanction'),
            'city'          => data_get($snap, 'letter.city'),
            'form_code'     => data_get($snap, 'letter.form_code'),
            'source'        => data_get($snap, 'source.type'),
            'has_snapshot'  => !empty($snap),
            'timeline'      => $timeline,
            'revoked_note'  => $l->status === 'revoked' ? $l->statuses->where('status', 'revoked')->last()?->note : null,
            'sp' => [
                'code'        => $rule?->code ?? data_get($snap, 'sp.code'),
                'name'        => $rule?->name ?? data_get($snap, 'sp.name'),
                'level'       => $rule?->sp_level ?? data_get($snap, 'sp.level'),
                'point'       => $rule?->point ?? data_get($snap, 'sp.point'),
                'description' => $rule?->description,
            ],
            'student' => [
                'id'               => $student?->id,
                'name'             => $student?->name ?? data_get($snap, 'student.name'),
                'nisn'             => $student?->nisn ?? data_get($snap, 'student.nisn'),
                'avatar_url'       => $student?->avatar_url,
                'class'            => data_get($snap, 'student.class') ?: $student?->current_classroom,
                'program'          => data_get($snap, 'student.program'),
                'major'            => data_get($snap, 'student.major') ?: data_get($snap, 'student.program'),
                'homeroom_teacher' => data_get($snap, 'student.homeroom_teacher'),
                'dormitory'        => data_get($snap, 'student.dormitory'),
                'parent_name'      => data_get($snap, 'student.parent_name'),
                'address'          => data_get($snap, 'student.address'),
            ],
            'period' => [
                'academic_year'  => $l->academicYear?->name ?? data_get($snap, 'period.academic_year'),
                'semester'       => $l->semester?->name ?? data_get($snap, 'period.semester'),
                'semester_label' => data_get($snap, 'period.semester_label'),
            ],
            'total_points'  => (int) data_get($snap, 'total_points', 0),
            'point_details' => [
                'total_points' => (int) data_get($details, 'total_points', 0),
                'groups'       => array_values(data_get($details, 'groups', [])),
                'items'        => array_values(data_get($details, 'items', [])),
            ],
            'violations'  => array_values(data_get($snap, 'violations', [])),
            'signatories' => [
                'student_affairs'  => data_get($snap, 'signatories.student_affairs') ?: null,
                'counselor'        => data_get($snap, 'signatories.counselor') ?: null,
                'principal'        => data_get($snap, 'signatories.principal') ?: null,
                'homeroom_teacher' => data_get($snap, 'signatories.homeroom_teacher') ?: data_get($snap, 'student.homeroom_teacher'),
                'parent'           => data_get($snap, 'signatories.parent') ?: data_get($snap, 'student.parent_name'),
            ],
            'document_url' => $l->document_path ? Storage::url($l->document_path) : null,
            'print_url'    => route('edu.student-sp-letter.letter', $l->id),
            'can_publish'  => $l->status === 'draft' && \App\Support\Rbac::can('edit'),
            'can_revoke'   => $l->status === 'draft' && \App\Support\Rbac::can('edit'),
            'can_print'    => $l->status === 'published',
            'summons' => [
                'applicable' => $this->needsSummons($l),
                'number'     => $l->summons_number,
                'meeting_date'  => data_get($snap, 'spem.meeting_date'),
                'meeting_label' => $this->meetingLabel($snap),
                'meeting_time'  => data_get($snap, 'spem.meeting_time'),
                'place'         => data_get($snap, 'spem.place'),
                // SPEM ikut terbit bersama SP II / SKET; surat lama tanpa nomor SPEM dibuatkan nomornya saat pertama dibuka.
                'can_print'  => $l->status === 'published' && $this->needsSummons($l),
                'print_url'  => route('edu.student-sp-letter.summons', $l->id),
            ],
            'created_by'   => $l->createdBy?->name,
            'created_at'   => $fmt($l->created_at),
            'updated_by'   => $l->updatedBy?->name,
            'updated_at'   => $fmt($l->updated_at),
        ];
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find      = $this->model->newQuery()->lockForUpdate()->findOrFail($id);
            $oldStatus = $find->status;

            $payload   = $this->model->rawPayloadUpdate($request, $find);
            $newStatus = $payload['status'];

            // Hanya draf yang bisa berubah status (-> published / revoked); selain itu status terkunci.
            if ($oldStatus !== 'draft' && $newStatus !== $oldStatus) {
                DB::rollBack();
                return $this->responseFailed('Status surat yang sudah bukan draf tidak dapat diubah.', 400);
            }

            if ($oldStatus === 'draft' && !in_array($newStatus, ['draft', 'published', 'revoked'], true)) {
                DB::rollBack();
                return $this->responseFailed('Draf hanya dapat diterbitkan atau dibatalkan.', 400);
            }

            $note = $this->cleanNote($request->input('status_note'));
            if ($newStatus === 'revoked' && $oldStatus !== 'revoked' && $note === null) {
                throw ValidationException::withMessages(['status_note' => 'Alasan pencabutan wajib diisi.']);
            }

            if ($request->hasFile('document')) {
                if ($find->document_path) {
                    Storage::disk('public')->delete($find->document_path);
                }
                $payload['document_path'] = $request->file('document')->store('sp-letters', 'public');
            }

            // Draf yang siswa / aturan SP / periodenya diubah: snapshot disusun ulang. Surat terbit tetap beku.
            if ($oldStatus === 'draft') {
                [$ayId, $semId] = $this->resolvePeriod($payload['academic_year_id'] ?? null, $payload['semester_id'] ?? null);
                $payload['academic_year_id'] = $ayId;
                $payload['semester_id']      = $semId;

                $changed = (int) $payload['student_id'] !== (int) $find->student_id
                    || (int) $payload['sp_rule_id'] !== (int) $find->sp_rule_id
                    || (int) $ayId !== (int) $find->academic_year_id
                    || (int) $semId !== (int) $find->semester_id;

                if ($changed) {
                    $payload['snapshot'] = $this->encode($this->buildSnapshot(
                        Student::findOrFail($payload['student_id']),
                        SpRule::findOrFail($payload['sp_rule_id']),
                        (int) $find->school_institution_id, $ayId, $semId, null, 'manual'
                    ));
                }
            }

            // Draf -> published = terbit: nomor dibuat oleh issue(), bukan dari input.
            // Draf -> revoked = dibatalkan: tidak memakai nomor surat.
            $leavingDraft = $oldStatus === 'draft' && $newStatus === 'published';
            if ($leavingDraft) {
                $payload['status'] = 'draft';
            }

            $find->update($payload);

            if ($leavingDraft) {
                $this->issue($find, 'published', $note);
            } elseif ($oldStatus !== $newStatus) {
                $this->logStatus($find, $newStatus, $note);
            }

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        $find = $this->model->find($id);

        if (!$find) {
            return $this->responseFailed('Data tidak ditemukan.', 404);
        }

        // Nomor yang sudah dipakai tidak boleh hilang dari urutan: surat terbit dicabut lewat status Dicabut (revoked).
        if ($find->status !== 'draft') {
            return $this->responseFailed('Surat yang sudah diterbitkan tidak dapat dihapus. Ubah statusnya menjadi Dicabut bila surat ingin dicabut.', 400);
        }

        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

    // ------------------------------------------------------------------
    // TERBITKAN + NOMOR SURAT
    // ------------------------------------------------------------------

    /**
     * Draf -> published, nomor surat dibuat otomatis.
     * SP II & SKET: $input['spem_date'] (Y-m-d) wajib; hari & tanggal pemanggilan wali dibekukan ke snapshot.spem.
     */
    function publish($id, array $input = [])
    {
        try {
            DB::beginTransaction();

            $letter = $this->model->newQuery()->lockForUpdate()->findOrFail($id);

            if ($letter->status !== 'draft') {
                DB::rollBack();
                return $this->responseFailed('Hanya surat berstatus draf yang dapat diterbitkan.', 400);
            }

            $meeting = $this->needsSummons($letter) ? $this->validateMeeting($input) : null;

            $this->issue($letter, 'published', null, $meeting);

            DB::commit();
            return $this->responseSuccess(200, 'Surat diterbitkan dengan nomor ' . $letter->letter_number . '.', $letter);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Batalkan draf (draft -> revoked) beserta alasannya. Alasan wajib; tersimpan di timeline status.
     * Hanya draf yang dapat dibatalkan; surat yang sudah bukan draf tidak dapat diubah.
     * Draf yang dibatalkan tidak memakai nomor surat. Surat revoked tidak dihitung oleh generateDraft(),
     * jadi draf pengganti dapat dibuat otomatis bila poin siswa masih memenuhi level SP tersebut.
     */
    function revokeDraft($id, ?string $note)
    {
        $note = $this->cleanNote($note);
        if ($note === null) {
            throw ValidationException::withMessages(['note' => 'Alasan pembatalan wajib diisi.']);
        }

        try {
            DB::beginTransaction();

            $letter = $this->model->newQuery()->lockForUpdate()->findOrFail($id);

            if ($letter->status !== 'draft') {
                DB::rollBack();
                return $this->responseFailed('Hanya surat berstatus draf yang dapat dibatalkan.', 400);
            }

            $letter->status = 'revoked';
            $letter->save();

            $this->logStatus($letter, 'revoked', $note);

            DB::commit();
            return $this->responseSuccess(200, 'Surat dibatalkan.', $letter);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Terbitkan surat: isi nomor (bila belum ada), tanggal terbit = hari ini, status, dan perbarui snapshot
     * (nomor & waktu terbit) supaya cetak ulang selalu sama. Harus dipanggil di dalam transaksi.
     */
    public function issue(StudentSpLetter $letter, string $status = 'published', ?string $note = null, ?array $meeting = null): StudentSpLetter
    {
        $now = now();

        // Surat lama yang sudah punya nomor sebelum fitur ini tetap memakai nomornya.
        if (!$letter->letter_number) {
            $letter->letter_number = $this->nextNumber((int) $letter->school_institution_id, $now, $this->levelOf($letter));
        }

        $letter->issued_at = $now->toDateString();
        $letter->status    = $status;

        // SP II & SKET: Surat Pemanggilan Wali (SPEM) terbit bersama suratnya.
        if ($status === 'published' && $this->needsSummons($letter)) {
            $this->assignSummons($letter, $now);
        }

        $snapshot = $this->decodeSnapshot($letter->snapshot);
        if ($snapshot) {
            data_set($snapshot, 'letter.number', $letter->letter_number);
            data_set($snapshot, 'letter.issued_at', $now->format('Y-m-d H:i:s'));
            $this->fillSpem($snapshot, $letter, $now, $meeting);
            $letter->snapshot = $this->encode($snapshot);
        }

        $letter->save();

        $this->logStatus($letter, $status, $note);

        return $letter;
    }

    // ------------------------------------------------------------------
    // SPEM (Surat Pemanggilan Wali)
    // ------------------------------------------------------------------

    /** SPEM hanya untuk SP II dan SKET. */
    public function needsSummons(StudentSpLetter $letter): bool
    {
        return in_array($this->levelOf($letter), self::SUMMONS_LEVELS, true);
    }

    /** Isi nomor SPEM (bila belum ada). Harus dipanggil di dalam transaksi; tidak memanggil save(). */
    protected function assignSummons(StudentSpLetter $letter, Carbon $now): void
    {
        // Surat yang sudah punya nomor SPEM tetap memakai nomornya.
        if ($letter->summons_number) {
            return;
        }

        $letter->summons_number    = $this->nextSequence((int) $letter->school_institution_id, $now, self::SUMMONS_NUMBER_FORMAT, 'summons_number');
        $letter->summons_issued_at = $now;
    }

    /** Validasi tanggal pemanggilan dari popup terbit; hari diturunkan dari tanggal. */
    protected function validateMeeting(array $input): array
    {
        Validator::make($input, [
            'spem_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [
            'spem_date.required'          => 'Tanggal pemanggilan wali wajib diisi.',
            'spem_date.date_format'       => 'Format tanggal pemanggilan tidak valid.',
            'spem_date.after_or_equal'    => 'Tanggal pemanggilan tidak boleh sebelum hari ini.',
        ])->validate();

        $date = Carbon::createFromFormat('Y-m-d', $input['spem_date'])->startOfDay();

        return [
            'meeting_date' => $date->format('Y-m-d'),
            'meeting_day'  => self::DAYS[$date->dayOfWeek],
            'meeting_time' => self::SPEM_DEFAULT_TIME,
            'place'        => self::SPEM_DEFAULT_PLACE,
        ];
    }

    /**
     * Tulis object snapshot.spem (nomor, waktu terbit, dan jadwal pemanggilan wali).
     * Jadwal ($meeting) hanya diisi bila ada; nilai yang sudah ada di snapshot tidak ditimpa dengan null.
     */
    protected function fillSpem(array &$snapshot, StudentSpLetter $letter, Carbon $now, ?array $meeting = null): void
    {
        if (!$letter->summons_number) {
            return;
        }

        $spem = array_merge($this->spemTemplate(), (array) data_get($snapshot, 'spem', []), [
            'number'    => $letter->summons_number,
            'issued_at' => $now->format('Y-m-d H:i:s'),
        ], $meeting ?? []);

        $snapshot['spem'] = $spem;
    }

    /** Bentuk baku object snapshot.spem. */
    protected function spemTemplate(): array
    {
        return [
            'number'       => null,   // diisi saat SP II / SKET diterbitkan
            'issued_at'    => null,
            'meeting_date' => null,   // Y-m-d, dari popup terbit
            'meeting_day'  => null,   // Senin, Selasa, ...
            'meeting_time' => self::SPEM_DEFAULT_TIME,
            'place'        => self::SPEM_DEFAULT_PLACE,
        ];
    }

    /** "Senin, 7 Desember 2026" dari snapshot.spem (null bila belum ditetapkan). */
    protected function meetingLabel(array $snap): ?string
    {
        $date = data_get($snap, 'spem.meeting_date');
        if (!$date) {
            return null;
        }
        $d = Carbon::parse($date);

        return self::DAYS[$d->dayOfWeek] . ', ' . $d->day . ' ' . self::MONTHS[$d->month] . ' ' . $d->year;
    }

    /**
     * Pastikan surat terbit SP II / SKET punya SPEM, lalu kembalikan suratnya. Surat yang terbit sebelum fitur SPEM
     * (tanpa nomor SPEM) dibuatkan nomornya saat SPEM pertama kali dibuka; cetak ulang selalu memakai nomor yang sama.
     */
    public function ensureSummons($id): StudentSpLetter
    {
        return DB::transaction(function () use ($id) {
            $letter = $this->model->newQuery()->lockForUpdate()->findOrFail($id);

            abort_unless($letter->status === 'published', 403, 'SPEM hanya dapat dicetak bila surat berstatus Diterbitkan.');
            abort_unless($this->needsSummons($letter), 404, 'SPEM hanya tersedia untuk SP II dan SKET.');

            if (!$letter->summons_number) {
                $now = now();
                $this->assignSummons($letter, $now);

                $snapshot = $this->decodeSnapshot($letter->snapshot);
                if ($snapshot) {
                    $this->fillSpem($snapshot, $letter, $now);
                    $letter->snapshot = $this->encode($snapshot);
                }

                $letter->save();
            }

            return $letter->load(['student', 'spRule']);
        });
    }

    /**
     * Cabut surat (status revoked) dan catat alasannya di timeline. Alasan wajib diisi.
     * Pembatasan "hanya draf" ditentukan pemanggil (mis. AttendanceCorrectionServices::revokeSpLetter).
     */
    public function revoke($id, ?string $note): StudentSpLetter
    {
        $note = $this->cleanNote($note);
        if ($note === null) {
            throw ValidationException::withMessages(['note' => 'Alasan pencabutan wajib diisi.']);
        }

        return DB::transaction(function () use ($id, $note) {
            $letter = $this->model->newQuery()->lockForUpdate()->findOrFail($id);

            if ($letter->status === 'revoked') {
                throw ValidationException::withMessages(['note' => 'Surat ini sudah dicabut.']);
            }

            $letter->status = 'revoked';
            $letter->save();

            $this->logStatus($letter, 'revoked', $note);

            return $letter;
        });
    }

    /** Catat satu baris timeline status. Harus dipanggil di dalam transaksi pemanggilnya. */
    protected function logStatus(StudentSpLetter $letter, string $status, ?string $note = null): StudentSpLetterStatus
    {
        return StudentSpLetterStatus::create([
            'school_institution_id' => $letter->school_institution_id,
            'student_sp_letter_id'  => $letter->id,
            'status'                => $status,
            'note'                  => $note,
        ]);
    }

    protected function cleanNote($note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : mb_substr($note, 0, 500);
    }

    /**
     * Level SP surat. Snapshot didahulukan (dibekukan saat draf dibuat); aturan SP dipakai untuk surat lama tanpa snapshot.
     */
    public function levelOf(StudentSpLetter $letter): int
    {
        $level = data_get($this->decodeSnapshot($letter->snapshot), 'sp.level')
            ?: SpRule::withoutGlobalScope('school_institution')->withTrashed()->whereKey($letter->sp_rule_id)->value('sp_level');

        return (int) $level;
    }

    /**
     * Nomor berurutan per lembaga per bulan, formatnya menurut level SP (lihat NUMBER_FORMATS), mis.
     *   SP1-SP3 : 001/S.Per./920.SMKSMUBA/XI/2026, 002/S.Per./920.SMKSMUBA/XI/2026, ...
     *   SKET    : 001/920/S.Ket/SMKMUBA/XI/2026, 002/920/S.Ket/SMKMUBA/XI/2026, ...
     * Urutan berikutnya = nomor terbesar dengan format & bulan yang sama + 1 (termasuk surat yang sudah dihapus agar nomor tidak dipakai ulang).
     * SP dan SKET beda format, jadi urutannya terpisah. Baris lembaga dikunci selama transaksi,
     * jadi dua penerbitan bersamaan tidak mendapat nomor yang sama.
     */
    protected function nextNumber(int $institutionId, Carbon $at, int $level = 0): string
    {
        $format = self::NUMBER_FORMATS[$level] ?? self::NUMBER_FORMATS['default'];

        return $this->nextSequence($institutionId, $at, $format, 'letter_number');
    }

    /**
     * Nomor berurutan per lembaga per bulan untuk satu format ({seq} paling depan) pada kolom $column
     * (letter_number untuk SP / SKET, summons_number untuk SPEM).
     */
    protected function nextSequence(int $institutionId, Carbon $at, string $format, string $column): string
    {
        DB::table('sys_school_institutions')->where('id', $institutionId)->lockForUpdate()->first();

        $suffix = strtr(substr($format, strlen('{seq}/')), [
            '{roman}' => self::ROMAN[$at->month],
            '{year}'  => (string) $at->year,
        ]);

        $last = StudentSpLetter::withoutGlobalScope('school_institution')->withTrashed()
            ->where('school_institution_id', $institutionId)
            ->where($column, 'ilike', '%/' . $suffix)
            ->pluck($column)
            ->map(fn ($n) => (int) strtok((string) $n, '/'))
            ->max() ?? 0;

        return str_pad($last + 1, 3, '0', STR_PAD_LEFT) . '/' . $suffix;
    }

    // ------------------------------------------------------------------
    // PEMBUATAN DRAF OTOMATIS (pelanggaran selesai + job)
    // ------------------------------------------------------------------

    /**
     * Buat draf SP bila poin pelanggaran siswa di semester aktif mencapai level SP.
     * Aman dipanggil berulang: satu siswa hanya mendapat satu surat per aturan SP per semester
     * (surat yang dihapus / dicabut dihitung ada, supaya tidak muncul lagi).
     *
     * @return StudentSpLetter|null surat baru, atau null bila belum mencapai level / sudah pernah dibuat
     */
    public function generateDraft(Student $student, int $institutionId, ?StudentViolation $trigger = null, string $source = 'job'): ?StudentSpLetter
    {
        return DB::transaction(function () use ($student, $institutionId, $trigger, $source) {
            // Kunci siswa: job dan alur pelanggaran tidak boleh membuat surat ganda bersamaan.
            Student::withoutGlobalScopes()->whereKey($student->id)->lockForUpdate()->first();

            [$ayId, $semId] = $this->activePeriod();
            if (!$semId && $trigger) {
                [$ayId, $semId] = [$trigger->academic_year_id, $trigger->semester_id];
            }
            if (!$semId) {
                return null;
            }

            $points = $this->violationPoints($institutionId, $student->id, $ayId, $semId);
            $rule   = $this->ruleFor($institutionId, $points);
            if (!$rule) {
                return null;
            }

            // Cek per PERIODE (tahun ajaran + semester): master semester dipakai ulang tiap tahun ajaran,
            // jadi semester_id saja tidak cukup membedakan periode.
            // Surat berstatus revoked (dicabut) TIDAK dihitung: surat itu sudah batal, sehingga bila poin siswa
            // masih memenuhi level SP-nya, draf baru dibuat. Surat yang terhapus (soft delete) tetap dihitung.
            $existsQuery = StudentSpLetter::withoutGlobalScope('school_institution')->withTrashed()
                ->where('school_institution_id', $institutionId)
                ->where('student_id', $student->id)
                ->where('sp_rule_id', $rule->id)
                ->where('status', '!=', 'revoked');
            $exists = $this->wherePeriod($existsQuery, $ayId, $semId)->exists();
            if ($exists) {
                return null;
            }

            $snapshot = $this->buildSnapshot($student, $rule, $institutionId, $ayId, $semId, $trigger, $source);

            $letter = StudentSpLetter::create([
                'school_institution_id' => $institutionId,
                'academic_year_id'      => $ayId,
                'semester_id'           => $semId,
                'student_id'            => $student->id,
                'sp_rule_id'            => $rule->id,
                'letter_number'         => null,
                'issued_at'             => now()->toDateString(),
                'status'                => 'draft',
                'reason_description'    => $this->reasonText($snapshot, $rule),
                'snapshot'              => $this->encode($snapshot),
            ]);

            $this->logStatus($letter, 'draft', $source === 'violation'
                ? 'Draf dibuat otomatis (dari pelanggaran).'
                : 'Draf dibuat otomatis (terjadwal).');

            return $letter;
        });
    }

    /**
     * Dipakai job: periksa semua siswa yang punya poin pelanggaran di semester aktif,
     * buat draf SP untuk yang sudah mencapai level SP. Mengembalikan jumlah draf baru.
     */
    public function detectAndGenerate(): int
    {
        [$ayId, $semId] = $this->activePeriod();
        if (!$semId) {
            return 0;
        }

        $created   = 0;
        $minPoints = [];   // lembaga => poin terkecil aturan SP aktif

        $query = StudentPoint::withoutGlobalScope('school_institution')
            ->where('semester_id', $semId)
            ->where('is_active', true)
            ->where('violation_points', '>', 0);
        $ayId ? $query->where('academic_year_id', $ayId) : $query->whereNull('academic_year_id');

        $query->chunkById(200, function ($rows) use (&$created, &$minPoints) {
            foreach ($rows as $row) {
                $inst = (int) $row->school_institution_id;

                $minPoints[$inst] ??= (int) SpRule::withoutGlobalScope('school_institution')
                    ->where('school_institution_id', $inst)->where('is_active', true)->where('point', '>', 0)->min('point');

                if ($minPoints[$inst] <= 0 || (int) $row->violation_points < $minPoints[$inst]) {
                    continue;
                }

                $student = Student::find($row->student_id);
                if (!$student || in_array($student->status, ['Non Aktif', 'Mutasi', 'Lulus'], true)) {
                    continue;
                }

                try {
                    if ($this->generateDraft($student, $inst, null, 'job')) {
                        $created++;
                    }
                } catch (\Throwable $e) {
                    report($e);   // satu siswa gagal tidak menghentikan yang lain
                }
            }
        });

        return $created;
    }

    // ------------------------------------------------------------------
    // POIN & PERIODE
    // ------------------------------------------------------------------

    /** [tahun ajaran aktif, semester aktif] (id). */
    public function activePeriod(): array
    {
        return [
            AcademicYear::where('status', 'Active')->latest('id')->value('id'),
            Semester::where('status', 'Active')->latest('id')->value('id'),
        ];
    }

    /** Periode kosong diisi periode aktif. */
    protected function resolvePeriod($ayId, $semId): array
    {
        if ($ayId && $semId) {
            return [(int) $ayId, (int) $semId];
        }

        [$activeAy, $activeSem] = $this->activePeriod();

        return [$ayId ? (int) $ayId : $activeAy, $semId ? (int) $semId : $activeSem];
    }

    /** Aturan SP aktif tertinggi yang poinnya sudah tercapai. */
    protected function ruleFor(int $institutionId, int $points): ?SpRule
    {
        if ($points <= 0) {
            return null;
        }

        return SpRule::withoutGlobalScope('school_institution')
            ->where('school_institution_id', $institutionId)
            ->where('is_active', true)
            ->where('point', '>', 0)
            ->where('point', '<=', $points)
            ->orderByDesc('point')
            ->first();
    }

    /** Total poin pelanggaran siswa pada rekap semester tersebut. */
    protected function violationPoints(int $institutionId, int $studentId, $ayId, $semId): int
    {
        $query = StudentPoint::withoutGlobalScope('school_institution')
            ->where('school_institution_id', $institutionId)
            ->where('student_id', $studentId);

        return (int) $this->wherePeriod($query, $ayId, $semId)->value('violation_points');
    }

    protected function wherePeriod($query, $ayId, $semId)
    {
        $ayId ? $query->where('academic_year_id', $ayId) : $query->whereNull('academic_year_id');
        $semId ? $query->where('semester_id', $semId) : $query->whereNull('semester_id');

        return $query;
    }

    /**
     * Rincian poin pelanggaran siswa pada satu semester, dikelompokkan dari transaksi poin negatif:
     *  - absensi     : Alpa, Terlambat, Terlambat (Toleransi), Pulang Lebih Awal  (per jenis)
     *  - pelanggaran : per kategori pelanggaran
     * Tiap baris: count = jumlah kejadian (mis. Alpa 3x), points = total poin dari kejadian itu.
     */
    public function pointDetails(int $institutionId, int $studentId, $ayId, $semId): array
    {
        $query = StudentPointTransaction::withoutGlobalScope('school_institution')
            ->where('school_institution_id', $institutionId)
            ->where('student_id', $studentId)
            ->where('points_delta', '<', 0);

        $rows = $this->wherePeriod($query, $ayId, $semId)
            ->get(['id', 'source_type', 'source_id', 'source_key', 'title', 'points_delta']);

        $violationIds = $rows->where('source_type', StudentViolation::class)->pluck('source_id')->filter()->unique()->values();
        $violations   = $violationIds->isEmpty()
            ? collect()
            : StudentViolation::withoutGlobalScopes()->with('category')->whereIn('id', $violationIds)->get()->keyBy('id');

        $items = [];
        foreach ($rows as $r) {
            if ($r->source_type === Attendance::class) {
                $group = 'absensi';
                $label = $this->attendanceLabel($r->title);
            } elseif ($r->source_type === StudentViolation::class) {
                $group = 'pelanggaran';
                $label = $violations->get($r->source_id)?->category?->name ?: 'Pelanggaran';
            } else {
                $group = 'lainnya';
                $label = class_basename((string) $r->source_type) ?: 'Lainnya';
            }

            $key = $group . ':' . $label;
            $items[$key] ??= ['group' => $group, 'label' => $label, 'count' => 0, 'points' => 0];
            $items[$key]['count']++;
            $items[$key]['points'] += abs((int) $r->points_delta);
        }

        $order = ['absensi' => 1, 'pelanggaran' => 2, 'lainnya' => 3];
        $items = array_values($items);
        usort_order($items, fn ($a, $b) => [$order[$a['group']], -$a['points']] <=> [$order[$b['group']], -$b['points']]);

        $groups = [];
        foreach (['absensi' => 'Absensi', 'pelanggaran' => 'Pelanggaran', 'lainnya' => 'Lainnya'] as $g => $label) {
            $in = array_filter($items, fn ($i) => $i['group'] === $g);
            if ($in) {
                $groups[$g] = [
                    'label'  => $label,
                    'count'  => array_sum(array_column($in, 'count')),
                    'points' => array_sum(array_column($in, 'points')),
                ];
            }
        }

        return [
            'total_points' => array_sum(array_column($items, 'points')),
            'groups'       => $groups,
            'items'        => $items,
        ];
    }

    protected function attendanceLabel(?string $title): string
    {
        $title = trim((string) $title);

        return match (true) {
            $title === ''                         => 'Absensi',
            $title === 'Alpa'                     => 'Alpa',
            str_contains($title, 'Toleransi')     => 'Terlambat (Toleransi)',
            str_contains($title, 'Terlambat')     => 'Terlambat',
            str_contains($title, 'Lebih Awal')    => 'Pulang Lebih Awal',
            default                               => $title,
        };
    }

    // ------------------------------------------------------------------
    // SNAPSHOT
    // ------------------------------------------------------------------

    /**
     * Snapshot JSON (version 1) untuk cetak surat. Dibekukan saat draf dibuat; nomor & waktu terbit
     * diperbarui saat surat diterbitkan.
     */
    public function buildSnapshot(Student $student, SpRule $sp, int $institutionId, $ayId, $semId, ?StudentViolation $trigger, string $source): array
    {
        $student->loadMissing(['parents', 'addresses']);

        // Kelas, wali kelas, jurusan, dan asrama dibekukan bersama snapshot (lihat StudentSnapshotIdentity)
        $identity = StudentSnapshotIdentity::build($student);

        $parents = $student->parents ?? collect();
        $ortu = $parents->firstWhere('relationship', 'father')?->name
            ?: $parents->firstWhere('relationship', 'mother')?->name
            ?: $parents->first()?->name;

        $addresses = $student->addresses ?? collect();
        $a      = $addresses->firstWhere('address_type', 'domicile') ?: $addresses->first();
        $alamat = $a ? implode(', ', array_filter([$a->address, $a->village, $a->district])) : null;

        $semester     = $semId ? Semester::find($semId) : null;
        $academicYear = $ayId ? AcademicYear::find($ayId) : null;
        $semName      = strtolower((string) $semester?->name);
        $semLabel     = str_contains($semName, 'genap') ? 'Genap' : (str_contains($semName, 'ganjil') ? 'Ganjil' : 'Genap/Ganjil');

        $details = $this->pointDetails($institutionId, $student->id, $ayId, $semId);
        $total   = $this->violationPoints($institutionId, $student->id, $ayId, $semId);

        // Pelanggaran dicatat (pemicu lebih dulu), lalu ringkasan absensi (mis. "Alpa 3 kali"); surat memuat maks. 3 baris.
        $others = $student->violations()->with('category')
            ->whereIn('status', ['approve', 'dibina', 'selesai'])
            ->when($semId, fn ($q) => $q->where('semester_id', $semId))
            ->when($trigger, fn ($q) => $q->where('id', '!=', $trigger->id))
            ->latest('occurred_at')->take(3)->get();

        $violations = collect($trigger ? [$trigger->loadMissing('category')] : [])->concat($others)->map(function ($x) use ($trigger) {
            $primary = $trigger && $x->id === $trigger->id;

            return [
                'id'          => $x->id,
                'category'    => $x->category?->name,
                'description' => $x->description,
                'occurred_at' => $x->occurred_at ? Carbon::parse($x->occurred_at)->format('Y-m-d H:i:s') : null,
                'label'       => trim($x->category?->name . ($primary && $x->description ? ' - ' . $x->description : '')),
            ];
        })->concat(
            collect($details['items'])->where('group', 'absensi')->map(fn ($i) => [
                'id' => null, 'category' => $i['label'], 'description' => null, 'occurred_at' => null,
                'label' => $i['label'] . ' ' . $i['count'] . ' kali',
            ])
        )->filter(fn ($i) => $i['label'] !== '')->take(3)->values()->all();

        $now = now();

        return [
            'version'    => 1,
            'created_at' => $now->format('Y-m-d H:i:s'),
            'source'     => ['type' => $source, 'violation_id' => $trigger?->id],
            'letter'     => [
                'number'    => null,   // diisi saat diterbitkan
                'issued_at' => $now->format('Y-m-d H:i:s'),
                'city'      => 'Pamekasan',
                'reason'    => $trigger?->description,
            ] + $this->letterTemplate($sp),
            'sp' => [
                'id'    => $sp->id,
                'code'  => $sp->code,
                'name'  => $sp->name,
                'level' => $sp->sp_level,
                'point' => $sp->point,
            ],
            'student' => [
                'id'               => $student->id,
                'name'             => $student->name,
                'nisn'             => $student->nisn,
                'class'            => $identity['class'],
                'program'          => $identity['program'],
                'homeroom_teacher' => $identity['homeroom_teacher'],
                'major'            => $identity['major'],
                'major_code'       => $identity['major_code'],
                'dormitory'        => $identity['dormitory'],   // teks siap cetak: "Nama Asrama / Kamar X"
                'boarding'         => $identity['boarding'],
                'parent_name'      => $ortu,
                'address'          => $alamat,
            ],
            'period' => [
                'academic_year_id' => $ayId,
                'semester_id'      => $semId,
                'academic_year'    => $academicYear?->name,
                'semester'         => $semester?->name,
                'semester_label'   => $semLabel,
            ],
            'total_points'  => $total,
            'point_details' => $details,
            'violations'    => $violations,
            'signatories'   => StudentSnapshotIdentity::signatories($identity, $ortu),
        ] + (in_array((int) $sp->sp_level, self::SUMMONS_LEVELS, true) ? ['spem' => $this->spemTemplate()] : []);
    }

    /**
     * Isi baku surat per level: sanksi, kode form (footer), dan butir pernyataan.
     * SKET (Surat Perjanjian) memuat butir perjanjian tetap, bukan daftar pelanggaran siswa, dan tidak punya kode form.
     */
    protected function letterTemplate(SpRule $sp): array
    {
        if ((int) $sp->sp_level === self::LEVEL_SKET) {
            return [
                'sanction'  => 'Tidak naik kelas',
                'form_code' => null,
                'pledges'   => [
                    'Melanggar peraturan sekolah',
                    'Tidak aktif sekolah',
                    'Tidak terlambat selama pelaksanaan ujian',
                    'Mempunyai alpa 1 di semester ganjil dan alpa 3 di semester genap',
                ],
            ];
        }

        return [
            'sanction'  => 'TIDAK BISA MENGIKUTI UJIAN',
            'form_code' => 'F.9.2-05-2019',
        ];
    }

    /** Alasan surat otomatis: total poin, batas SP, dan rincian poin. */
    protected function reasonText(array $snapshot, SpRule $sp): string
    {
        $parts = collect(data_get($snapshot, 'point_details.items', []))
            ->map(fn ($i) => $i['label'] . ' ' . $i['count'] . 'x (' . $i['points'] . ' poin)')
            ->implode(', ');

        $period = trim('semester ' . (data_get($snapshot, 'period.semester') ?: '-') . ' ' . (data_get($snapshot, 'period.academic_year') ?: ''));

        return 'Akumulasi poin pelanggaran ' . data_get($snapshot, 'total_points', 0) . ' poin pada ' . $period
            . ' mencapai batas ' . $sp->code . ' (' . $sp->point . ' poin).'
            . ($parts !== '' ? ' Rincian: ' . $parts . '.' : '');
    }

    // ------------------------------------------------------------------

    protected function encode(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function decodeSnapshot($raw): ?array
    {
        $data = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (is_string($data)) {
            $data = json_decode($data, true);   // snapshot lama bisa ter-encode dua kali
        }

        return is_array($data) ? $data : null;
    }
}