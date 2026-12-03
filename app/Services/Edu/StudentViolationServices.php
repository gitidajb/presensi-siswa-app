<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\StudentCounselingMinute;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Edu\StudentViolation;
use App\Models\Edu\StudentViolationStatus;
use App\Models\Std\Student;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Services\Core\ImageUploadService;

class StudentViolationServices
{
    use ResponderHelper;

    protected $model;
    protected ImageUploadService $files;

    /** Folder bukti pelanggaran (di disk media / Google Drive) & sisi terpanjang maksimal foto (piksel). */
    protected const EVIDENCE_DIR      = 'violations/evidence';
    protected const EVIDENCE_MAX_SIDE = 1280;

    public function __construct()
    {
        $this->model = new StudentViolation();
        $this->files = app(ImageUploadService::class);
    }

    /** Foto diperkecil + dikompres, PDF diunggah apa adanya; disimpan di disk media (MEDIA_DISK). */
    protected function uploadEvidence($file): string
    {
        return $this->files->upload($file, self::EVIDENCE_DIR, self::EVIDENCE_MAX_SIDE);
    }

    /**
     * Hapus bukti lama hanya bila tidak lagi dirujuk riwayat status.
     * Riwayat status menyimpan path bukti yang sama (jejak audit), jadi file itu tidak boleh hilang.
     */
    protected function deleteEvidenceIfUnused(?string $path): void
    {
        if ($path && !StudentViolationStatus::where('evidence_path', $path)->exists()) {
            $this->files->delete($path);
        }
    }

    function index()
    {
        return $this->model->all();
    }

    function store($request)
    {
        $newEvidence = null;

        try {
            DB::beginTransaction();

            $student = Student::find($request->student_id);
            if (!$student) {
                throw new Exception("Student not found", 401);
            }

            $classroomId = $student?->classRoomLatest?->id;
            if (!$classroomId) {
                throw new Exception("Classroom not found", 401);
            }

            // Payload insert
            $payload = $this->model->rawPayloadInsert($request);
            if ($request->hasFile('evidence')) {
                $newEvidence = $this->uploadEvidence($request->file('evidence'));
                $payload['evidence_path'] = $newEvidence;
            }
            $payload['classroom_id'] = $classroomId;
            // insert
            $insert = $this->model->create($payload);

            // Catat histori status awal
            StudentViolationStatus::create([
                'school_institution_id' => $insert->school_institution_id,
                'student_violation_id'  => $insert->id,
                'status'                => $insert->status,
                'system_note'           => 'Pelanggaran dicatat dengan status ' . StudentViolation::statusLabel($insert->status) . '.',
                'reporter_note'         => $request->reporter_note,
                'evidence_path'         => $insert->evidence_path,
            ]);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->files->delete($newEvidence);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->model->find($id);
    }

    function show($id)
    {
        $v = $this->model->with([
            'student',
            'category.violationSeverity',
            'academicYear',
            'semester',
            'createdBy',
            'statuses' => fn($q) => $q->with('createdBy')->orderByDesc('id'),
            'counselingMinutes',
        ])->findOrFail($id);

        $fmt = fn($date, $format = 'd/m/Y H:i') => $date ? \Carbon\Carbon::parse($date)->format($format) : null;

        // check total point siswa
        $studentPoint = StudentPoint::where('school_institution_id', $v->school_institution_id)
            ->where('academic_year_id', $v->academic_year_id)
            ->where('semester_id', $v->semester_id)
            ->where('student_id', $v->student_id)
            ->where('classroom_id', $v->classroom_id)
            ->first();
        $currentViolationPoints = (int) optional($studentPoint)->violation_points ?? 0;

        // check total point siswa dengan surat peringatan
        $sp = sp($currentViolationPoints) ?? null;


        return [
            'id'            => $v->id,
            'student'       => optional($v->student)->name,
            'nisn'          => optional($v->student)->nisn,
            'category'      => optional($v->category)->name,
            'severity'      => optional(optional($v->category)->violationSeverity)->name,
            'point'         => optional($v->category)->point,
            't_point'       => $currentViolationPoints,
            'academic_year' => optional($v->academicYear)->name,
            'semester'      => optional($v->semester)->name,
            'occurred_at'   => $fmt($v->occurred_at),
            'status'        => $v->status,
            'status_badge'  => StudentViolation::statusBadge($v->status),
            'actions'       => StudentViolation::actionsFor($v->status),
            'description'   => $v->description,
            'action_taken'  => $v->action_taken,
            'evidence_url'  => $v->evidence_url,
            'created_by'    => optional($v->createdBy)->name,
            'created_at'    => $fmt($v->created_at),
            'statuses'      => $v->statuses->map(fn($s) => [
                'status'        => $s->status,
                'status_badge'  => StudentViolation::statusBadge($s->status),
                'color'         => StudentViolation::statusColor($s->status),
                'system_note'   => $s->system_note,
                'reporter_note' => $s->reporter_note,
                'evidence_url' => $s->evidence_url,
                'by'           => optional($s->createdBy)->name,
                'at'           => $fmt($s->created_at),
            ])->values(),
            'minutes'       => $v->counselingMinutes->map(fn($c) => [
                'id'              => $c->id,
                'print_url'       => route('edu.student-violation.minute', $c->id),
                'document_number' => $c->document_number,
                'session_at'      => $fmt($c->session_at),
                'status'          => ucfirst(str_replace('_', ' ', $c->status)),
            ])->values(),
            'sp'              => $sp,
        ];
    }

    function update($request, $id)
    {
        $newEvidence = null;

        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);

            if (!StudentViolation::canEdit($find->status)) {
                DB::rollBack();
                return $this->responseFailed('Laporan yang sudah ditinjau tidak dapat diedit.', 400);
            }
            $oldStatus = $find->status;

            // Payload update
            $payload = $this->model->rawPayloadUpdate($request, $find);
            $oldEvidence = null;
            if ($request->hasFile('evidence')) {
                $oldEvidence = $find->evidence_path;
                $newEvidence = $this->uploadEvidence($request->file('evidence'));
                $payload['evidence_path'] = $newEvidence;
            }

            $find->update($payload);

            // Catat histori jika status berubah atau ada catatan baru
            if ($find->wasChanged('status') || $request->filled('reporter_note')) {
                StudentViolationStatus::create([
                    'school_institution_id' => $find->school_institution_id,
                    'student_violation_id'  => $find->id,
                    'status'                => $find->status,
                    'system_note'           => $find->wasChanged('status')
                        ? 'Status diubah dari ' . StudentViolation::statusLabel($oldStatus) . ' menjadi ' . StudentViolation::statusLabel($find->status) . '.'
                        : null,
                    'reporter_note'         => $request->reporter_note,
                    'evidence_path'         => $find->evidence_path,
                ]);
            }
            DB::commit();

            // bukti lama dihapus setelah data tersimpan (kecuali masih dirujuk riwayat status)
            $this->deleteEvidenceIfUnused($oldEvidence);

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->files->delete($newEvidence);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function changeStatus($request, $id)
    {
        $evidence = null;

        try {
            DB::beginTransaction();

            $v = $this->model->with(['category', 'student.latestPoint'])->lockForUpdate()->findOrFail($id);
            // return $v;
            $to = $request->status;

            if (!in_array($to, StudentViolation::TRANSITIONS[$v->status] ?? [], true)) {
                DB::rollBack();
                return $this->responseFailed(
                    'Status tidak dapat diubah dari ' . StudentViolation::statusLabel($v->status) . ' ke ' . StudentViolation::statusLabel($to) . '.',
                    400
                );
            }

            $systemNote = null;
            $message = 'Status laporan diperbarui.';

            switch ($to) {
                case 'ditinjau':
                    $systemNote = 'Laporan sedang ditinjau.';
                    $message = 'Laporan sedang ditinjau.';
                    break;

                case 'approve':
                    $point = $this->postPoints($v);
                    $systemNote = 'Laporan disetujui. Poin pelanggaran sebesar ' . $point . ' ditambahkan ke siswa.';
                    $message = 'Laporan disetujui. Poin pelanggaran sebesar ' . $point . ' ditambahkan ke siswa.';
                    break;

                case 'reject':
                    $systemNote = 'Laporan ditolak.';
                    $message = 'Laporan ditolak.';
                    break;

                case 'dibina':
                    if ($request->hasFile('evidence')) {
                        $evidence = $this->uploadEvidence($request->file('evidence'));
                    }
                    $systemNote = 'Siswa dalam proses pembinaan.';
                    $message = 'Laporan masuk tahap pembinaan.';
                    break;

                case 'selesai':
                    // Poin semester aktif mencapai level SP -> draf SP dibuat (belum bernomor, diterbitkan manual).
                    $spMessage = '';
                    if ($v->student && $letter = app(StudentSpLetterServices::class)->generateDraft($v->student, (int) $v->school_institution_id, $v, 'violation')) {
                        $letter->loadMissing('spRule');
                        $spMessage = ' dan draf ' . optional($letter->spRule)->code . ' (belum diterbitkan)';
                    }
                    $minute = $this->createMinute($v);
                    $systemNote = 'Laporan selesai. Berita acara ' . $minute->document_number . $spMessage . ' telah dibuat.';
                    $message = 'Laporan selesai. Berita acara ' . $minute->document_number . $spMessage . ' telah dibuat.';
                    break;
            }

            $v->update(['status' => $to]);

            StudentViolationStatus::create([
                'school_institution_id' => $v->school_institution_id,
                'student_violation_id'  => $v->id,
                'status'                => $to,
                'system_note'           => $systemNote,
                'reporter_note'         => $request->reporter_note,
                'evidence_path'         => $evidence,
            ]);

            DB::commit();
            return $this->responseSuccess(200, $message, $v);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->files->delete($evidence);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Saat approve: catat transaksi poin (negatif) dan tambahkan ke rekap poin siswa.
     * Dijaga agar satu pelanggaran tidak pernah diposting dua kali.
     */
    protected function postPoints(StudentViolation $v): int
    {
        $point = (int) optional($v->category)->point;

        $already = StudentPointTransaction::where('source_type', StudentViolation::class)
            ->where('source_id', $v->id)
            ->exists();
        if ($already) {
            return $point;
        }

        StudentPointTransaction::create([
            'school_institution_id' => $v->school_institution_id,
            'academic_year_id'      => $v->academic_year_id,
            'semester_id'           => $v->semester_id,
            'student_id'            => $v->student_id,
            'classroom_id'          => $v->classroom_id,
            'source_type'           => StudentViolation::class,
            'source_id'             => $v->id,
            'points_delta'          => -$point,
            'occurred_at'           => $v->occurred_at,
        ]);

        // Kelas siswa saat ini (Student::classRoomLatest -> class_id)
        $v->loadMissing('student.classRoomLatest');
        $classroomId = $v->student?->classRoomLatest?->id;

        $recap = StudentPoint::firstOrCreate(
            [
                'school_institution_id' => $v->school_institution_id,
                'academic_year_id'      => $v->academic_year_id,
                'semester_id'           => $v->semester_id,
                'student_id'            => $v->student_id,
                'classroom_id'          => $classroomId,
            ],
            ['reward_points' => 0, 'violation_points' => 0, 'is_active' => true]
        );
        $recap->increment('violation_points', $point);

        return $point;
    }

    /**
     * Saat selesai: buat berita acara pembinaan dari data pelanggaran dan catatan pembinaan.
     */
    protected function createMinute(StudentViolation $v): StudentCounselingMinute
    {
        $counselingNote = $v->statuses()->where('status', 'dibina')->latest('id')->value('reporter_note');

        $minute = StudentCounselingMinute::create([
            'school_institution_id' => $v->school_institution_id,
            'student_violation_id'  => $v->id,
            'student_id'            => $v->student_id,
            'document_number'       => $this->nextMinuteNumber(),
            'session_at'            => now(),
            'problem_description'   => $v->description,
            'counseling_result'     => $counselingNote,
            'action_agreement'      => $v->action_taken,
            'status'                => 'completed',
        ]);

        // Bekukan data siswa/pelanggaran ke snapshot agar cetak ulang di kemudian hari tetap sama
        return (new StudentCounselingMinuteServices())->freezeSnapshot($minute);
    }

    // Format: BA/2026/10/0001 (urut per bulan)
    protected function nextMinuteNumber(): string
    {
        $prefix = 'BA/' . now()->format('Y/m') . '/';
        $seq = StudentCounselingMinute::withTrashed()->where('document_number', 'ilike', $prefix . '%')->count() + 1;

        do {
            $number = $prefix . str_pad($seq++, 4, '0', STR_PAD_LEFT);
        } while (StudentCounselingMinute::withTrashed()->where('document_number', $number)->exists());

        return $number;
    }

    function destroy($id)
    {
        $find = $this->model->find($id);

        if (!StudentViolation::canDelete($find->status)) {
            return $this->responseFailed('Laporan yang sudah disetujui atau ditolak tidak dapat dihapus.', 400);
        }
        if ($find->counselingMinutes()->count() > 0) {
            return $this->responseFailed('Pelanggaran ini sudah memiliki berita acara pembinaan sehingga tidak dapat dihapus.', 400);
        }

        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}