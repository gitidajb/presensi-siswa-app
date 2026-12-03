<?php

namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Models\Std\Student;
use Illuminate\Support\Facades\DB;

class GraduationServices
{
    use ResponderHelper;

    protected $modelStudent;

    public function __construct()
    {
        $this->modelStudent = new Student();
    }

    /**
     * Daftar calon lulus: siswa AKTIF yang kelas terakhirnya = $classId.
     * (Siswa Non Aktif / Mutasi / sudah Lulus tidak ikut ditampilkan.)
     */
    public function studentsByClass($classId)
    {
        if (!$classId) {
            return $this->responseFailed('Class id is required', 422);
        }

        $data = $this->modelStudent
            ->where('status', 'Aktif')
            ->whereHas('classRoomLatest', function ($query) use ($classId) {
                $query->where('class_id', $classId);
            })
            ->with('classRoomLatest.class')
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'nipd' => $s->nipd,
                'nisn' => $s->nisn,
                'tanggal_lulus' => $s->graduated_at,
                'code'          => $s->code,
                'tetala'        => $s->birth_place . ', ' . ($s->birth_date ? $s->birth_date->format('d-m-Y') : '-'),
                'gender'        => $s->gender,
                'no_telp'       => $s->phone,
                'status' => $s->status,
                'class_name' => optional(optional($s->classRoomLatest)->class)->name,
            ])
            ->values();

        return $this->responseSuccess(200, 'Success', $data);
    }

    /**
     * Tetapkan siswa lulus.
     * Request: student_ids (array id siswa).
     * Hanya siswa berstatus Aktif yang diproses; status -> Lulus, graduated_at -> sekarang.
     */
    public function graduate($request)
    {
        $studentIds = collect($request->student_ids ?? [])
            ->filter(fn($id) => is_numeric($id))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        if ($studentIds->isEmpty()) {
            return $this->responseFailed('student_ids are required', 422);
        }

        try {
            DB::beginTransaction();

            $now = now();
            $updated = $this->modelStudent
                ->whereIn('id', $studentIds)
                ->where('status', 'Aktif')
                ->update([
                    'status' => 'Lulus',
                    'graduated_at' => $now,
                    'updated_by' => auth()->id(),
                    'updated_at' => $now,
                ]);

            if ($updated === 0) {
                DB::rollBack();
                return $this->responseFailed('Tidak ada siswa aktif yang dapat diluluskan (mungkin sudah berstatus Lulus).', 422);
            }

            DB::commit();

            return $this->responseSuccess(200, 'Success', [
                'updated' => $updated,
                'skipped' => $studentIds->count() - $updated,
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /**
     * Detail siswa yang sudah lulus beserta SELURUH histori pelanggaran, prestasi, SP, dan kelas.
     * Dikembalikan sebagai array sederhana untuk modal "Detail Kelulusan".
     */
    public function detail($id)
    {
        $student = $this->modelStudent
            ->where('status', 'Lulus')
            ->with([
                'code',
                'addresses',
                'parents',
                'educations',
                'latestPoint',
                'classRoomLatest.class',
                'classRooms' => fn($q) => $q->with(['class', 'academicYear', 'semester'])->orderByDesc('id'),
                'spLetters' => fn($q) => $q->with(['spRule', 'academicYear', 'semester'])->orderByDesc('issued_at')->orderByDesc('id'),
                'violations' => fn($q) => $q->with([
                    'category.violationSeverity',
                    'academicYear',
                    'semester',
                    'statuses' => fn($s) => $s->with('createdBy')->orderBy('created_at')->orderBy('id'),
                    'counselingMinutes',
                ])->orderByDesc('occurred_at')->orderByDesc('id'),
                'achievements' => fn($q) => $q->with([
                    'category.achievementSeverity',
                    'academicYear',
                    'semester',
                    'statuses' => fn($s) => $s->with('createdBy')->reorder()->orderBy('created_at')->orderBy('id'),
                ])->orderByDesc('occurred_at')->orderByDesc('id'),
            ])
            ->find($id);

        if (!$student) {
            return $this->responseFailed('Data siswa lulus tidak ditemukan', 404);
        }

        $vioCounted = ['approve', 'dibina', 'selesai'];   // poin pelanggaran yang sudah masuk ke siswa
        $achCounted = ['approve', 'selesai'];             // poin prestasi yang sudah masuk ke siswa

        $violations = $student->violations->map(function ($v) {
            $cat = $v->category;

            return [
                'id' => $v->id,
                'occurred_at' => optional($v->occurred_at)->toDateTimeString() ?? $v->occurred_at,
                'category' => optional($cat)->name,
                'category_code' => optional($cat)->code,
                'severity' => optional(optional($cat)->violationSeverity)->name,
                'point' => abs((int) optional($cat)->point),
                'status' => $v->status,
                'description' => $v->description,
                'action_taken' => $v->action_taken,
                'evidence_path' => $v->evidence_path,
                'evidence_url' => $v->evidence_url,
                'academic_year' => optional($v->academicYear)->name,
                'semester' => optional($v->semester)->name,
                'statuses' => $v->statuses->map(fn($st) => [
                    'status' => $st->status,
                    'system_note' => $st->system_note,
                    'note' => $st->reporter_note,
                    'evidence_path' => $st->evidence_path,
                    'evidence_url' => $st->evidence_url,
                    'at' => optional($st->created_at)->toDateTimeString(),
                    'by' => optional($st->createdBy)->name,
                ])->values(),
                'minutes' => $v->counselingMinutes->map(fn($m) => [
                    'id' => $m->id,
                    'document_number' => $m->document_number,
                    'session_at' => $m->session_at,
                    'status' => $m->status,
                    'problem_description' => $m->problem_description,
                    'counseling_result' => $m->counseling_result,
                    'action_agreement' => $m->action_agreement,
                ])->values(),
            ];
        })->values();

        $achievements = $student->achievements->map(function ($a) {
            $cat = $a->category;

            return [
                'id' => $a->id,
                'occurred_at' => optional($a->occurred_at)->toDateTimeString() ?? $a->occurred_at,
                'category' => optional($cat)->name,
                'category_code' => optional($cat)->code,
                'severity' => optional(optional($cat)->achievementSeverity)->name,
                'point' => abs((int) optional($cat)->point),
                'status' => $a->status,
                'description' => $a->description,
                'evidence_path' => $a->evidence_path,
                'academic_year' => optional($a->academicYear)->name,
                'semester' => optional($a->semester)->name,
                'statuses' => $a->statuses->map(fn($st) => [
                    'status' => $st->status,
                    'system_note' => $st->system_note,
                    'note' => $st->reviewer_note,
                    'evidence_path' => $st->evidence_path,
                    'at' => optional($st->created_at)->toDateTimeString(),
                    'by' => optional($st->createdBy)->name,
                ])->values(),
            ];
        })->values();

        $spLetters = $student->spLetters->map(fn($l) => [
            'id' => $l->id,
            'letter_number' => $l->letter_number,
            'issued_at' => optional($l->issued_at)->toDateString() ?? $l->issued_at,
            'status' => $l->status,
            'rule_code' => optional($l->spRule)->code,
            'rule_description' => optional($l->spRule)->description,
            'reason' => $l->reason_description,
            'academic_year' => optional($l->academicYear)->name,
            'semester' => optional($l->semester)->name,
        ])->values();

        $classes = $student->classRooms->map(fn($c) => [
            'class' => optional($c->class)->name,
            'academic_year' => optional($c->academicYear)->name,
            'semester' => optional($c->semester)->name,
        ])->values();

        $domicile = $student->addresses->firstWhere('address_type', 'domicile') ?? $student->addresses->first();

        $data = [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'gender' => $student->gender,
                'nisn' => $student->nisn,
                'nipd' => $student->nipd,
                'nik' => $student->nik,
                'code' => optional($student->code)->code,
                'birth_place' => $student->birth_place,
                'birth_date' => optional($student->birth_date)->toDateString(),
                'religion' => $student->religion,
                'mobile' => $student->mobile,
                'email' => $student->email,
                'avatar' => $student->avatar,
                'avatar_url' => $student->avatar_url,
                'graduated_at' => optional($student->graduated_at)->toDateTimeString(),
                'last_class' => optional(optional($student->classRoomLatest)->class)->name,
                'school_origin' => optional($student->educations->first())->school_name,
                'address' => $domicile ? [
                    'address' => $domicile->address,
                    'rt' => $domicile->rt,
                    'rw' => $domicile->rw,
                    'village' => $domicile->village,
                    'district' => $domicile->district,
                    'regency' => $domicile->regency,
                    'province' => $domicile->province,
                ] : null,
                'parents' => $student->parents->map(fn($p) => [
                    'relationship' => $p->relationship,
                    'name' => $p->name,
                    'occupation' => $p->occupation,
                ])->values(),
            ],
            'summary' => [
                'violation_total' => $violations->count(),
                'violation_points' => (int) $violations->filter(fn($v) => in_array($v['status'], $vioCounted, true))->sum('point'),
                'achievement_total' => $achievements->count(),
                'achievement_points' => (int) $achievements->filter(fn($a) => in_array($a['status'], $achCounted, true))->sum('point'),
                'sp_total' => $spLetters->count(),
                'latest_violation_points' => optional($student->latestPoint)->violation_points,
                'latest_reward_points' => optional($student->latestPoint)->reward_points,
            ],
            'violations' => $violations,
            'achievements' => $achievements,
            'sp_letters' => $spLetters,
            'classes' => $classes,
        ];

        return $this->responseSuccess(200, 'Success', $data);
    }
}