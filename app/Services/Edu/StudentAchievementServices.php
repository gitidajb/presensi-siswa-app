<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\StudentAchievement;
use App\Models\Edu\StudentAchievementStatus;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Std\Student;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Services\Core\ImageUploadService;

class StudentAchievementServices
{
    use ResponderHelper;

    protected $model;
    protected ImageUploadService $files;

    /** Folder bukti prestasi (di disk media / Google Drive) & sisi terpanjang maksimal foto (piksel). */
    protected const EVIDENCE_DIR      = 'achievements/evidence';
    protected const EVIDENCE_MAX_SIDE = 1280;

    public function __construct()
    {
        $this->model = new StudentAchievement();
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
        if ($path && !StudentAchievementStatus::where('evidence_path', $path)->exists()) {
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
            // insert

            $payload['classroom_id'] = $classroomId;

            $insert = $this->model->create($payload);

            // Catat histori status awal
            StudentAchievementStatus::create([
                'school_institution_id'  => $insert->school_institution_id,
                'student_achievement_id' => $insert->id,
                'status'                 => $insert->status,
                'system_note'            => 'Prestasi dicatat dengan status ' . StudentAchievement::statusLabel($insert->status) . '.',
                'evidence_path'          => $insert->evidence_path,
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
        $a = $this->model->with([
            'student',
            'category.achievementSeverity',
            'academicYear',
            'semester',
            'createdBy',
            'statuses' => fn($q) => $q->with('createdBy')->orderByDesc('id'),
        ])->findOrFail($id);

        $fmt = fn($date, $format = 'd/m/Y H:i') => $date ? \Carbon\Carbon::parse($date)->format($format) : null;

        return [
            'id'            => $a->id,
            'student'       => optional($a->student)->name,
            'nisn'          => optional($a->student)->nisn,
            'category'      => optional($a->category)->name,
            'severity'      => optional(optional($a->category)->achievementSeverity)->name,
            'point'         => optional($a->category)->point,
            'academic_year' => optional($a->academicYear)->name,
            'semester'      => optional($a->semester)->name,
            'occurred_at'   => $fmt($a->occurred_at),
            'status'        => $a->status,
            'status_badge'  => StudentAchievement::statusBadge($a->status),
            'actions'       => StudentAchievement::actionsFor($a->status),
            'description'   => $a->description,
            'evidence_url'  => $a->evidence_url,
            'created_by'    => optional($a->createdBy)->name,
            'created_at'    => $fmt($a->created_at),
            'statuses'      => $a->statuses->map(fn($s) => [
                'status'        => $s->status,
                'status_badge'  => StudentAchievement::statusBadge($s->status),
                'color'         => StudentAchievement::statusColor($s->status),
                'system_note'   => $s->system_note,
                'reviewer_note' => $s->reviewer_note,
                'evidence_url'  => $s->evidence_url,
                'by'            => optional($s->createdBy)->name,
                'at'            => $fmt($s->created_at),
            ])->values(),
        ];
    }

    function update($request, $id)
    {
        $newEvidence = null;

        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);

            if (!StudentAchievement::canEdit($find->status)) {
                DB::rollBack();
                return $this->responseFailed('Prestasi yang sudah ditinjau tidak dapat diedit.', 400);
            }

            // Payload update (status tidak ikut berubah)
            $payload = $this->model->rawPayloadUpdate($request, $find);
            $oldEvidence = null;
            if ($request->hasFile('evidence')) {
                $oldEvidence = $find->evidence_path;
                $newEvidence = $this->uploadEvidence($request->file('evidence'));
                $payload['evidence_path'] = $newEvidence;
            }

            $find->update($payload);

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
        try {
            DB::beginTransaction();

            $a = $this->model->with(['category'])->lockForUpdate()->findOrFail($id);
            $to = $request->status;

            if (!in_array($to, StudentAchievement::TRANSITIONS[$a->status] ?? [], true)) {
                DB::rollBack();
                return $this->responseFailed(
                    'Status tidak dapat diubah dari ' . StudentAchievement::statusLabel($a->status) . ' ke ' . StudentAchievement::statusLabel($to) . '.',
                    400
                );
            }

            $systemNote = null;
            $message = 'Status prestasi diperbarui.';

            switch ($to) {
                case 'ditinjau':
                    $systemNote = 'Prestasi sedang ditinjau.';
                    $message = 'Prestasi sedang ditinjau.';
                    break;

                case 'approve':
                    $point = $this->postPoints($a);
                    $systemNote = 'Prestasi disetujui. Poin penghargaan sebesar ' . $point . ' ditambahkan ke siswa.';
                    $message = 'Prestasi disetujui. Poin penghargaan sebesar ' . $point . ' ditambahkan ke siswa.';
                    break;

                case 'reject':
                    $systemNote = 'Prestasi ditolak.';
                    $message = 'Prestasi ditolak.';
                    break;

                case 'selesai':
                    $systemNote = 'Prestasi selesai diproses.';
                    $message = 'Prestasi selesai diproses.';
                    break;
            }

            $a->update(['status' => $to]);

            StudentAchievementStatus::create([
                'school_institution_id'  => $a->school_institution_id,
                'student_achievement_id' => $a->id,
                'status'                 => $to,
                'system_note'            => $systemNote,
                'reviewer_note'          => $request->reviewer_note,
            ]);

            DB::commit();
            return $this->responseSuccess(200, $message, $a);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Saat approve: catat transaksi poin (positif) dan tambahkan ke reward_points rekap siswa.
     * Dijaga agar satu prestasi tidak pernah diposting dua kali.
     */
    protected function postPoints(StudentAchievement $a): int
    {
        $point = (int) optional($a->category)->point;

        $already = StudentPointTransaction::where('source_type', StudentAchievement::class)
            ->where('source_id', $a->id)
            ->exists();
        if ($already) {
            return $point;
        }

        StudentPointTransaction::create([
            'school_institution_id' => $a->school_institution_id,
            'academic_year_id'      => $a->academic_year_id,
            'semester_id'           => $a->semester_id,
            'student_id'            => $a->student_id,
            'classroom_id'          => $a->classroom_id,
            'source_type'           => StudentAchievement::class,
            'source_id'             => $a->id,
            'points_delta'          => $point,
            'occurred_at'           => $a->occurred_at,
        ]);

        $recap = StudentPoint::firstOrCreate(
            [
                'school_institution_id' => $a->school_institution_id,
                'academic_year_id'      => $a->academic_year_id,
                'semester_id'           => $a->semester_id,
                'student_id'            => $a->student_id,
                'classroom_id'          => $a->classroom_id,
            ],
            ['reward_points' => 0, 'is_active' => true]
        );
        $recap->increment('reward_points', $point);

        return $point;
    }

    function destroy($id)
    {
        $find = $this->model->findOrFail($id);

        if (!StudentAchievement::canDelete($find->status)) {
            return $this->responseFailed('Prestasi yang sudah disetujui atau ditolak tidak dapat dihapus.', 400);
        }

        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}