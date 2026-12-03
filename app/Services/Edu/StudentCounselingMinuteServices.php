<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Edu\StudentCounselingMinute;
use App\Support\StudentSnapshotIdentity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentCounselingMinuteServices
{
    use ResponderHelper;

    protected $model;
    protected $defaultCounselor;
    protected $acknowledger;

    // Nilai bawaan dokumen (sama dengan surat peringatan)
    const CITY              = 'Pamekasan';
    const DEFAULT_COUNSELOR = 'ABD. SYUKKUR, SE.';
    const ACKNOWLEDGER      = null;

    public function __construct()
    {
        $this->model = new StudentCounselingMinute();
        $this->defaultCounselor = auth()->user()?->name ?? self::DEFAULT_COUNSELOR;
        $this->acknowledger     = StudentSnapshotIdentity::config('app_kepsek', self::ACKNOWLEDGER);
    }

    function index()
    {
        return $this->model->all();
    }

    /**
     * Susun snapshot lengkap berita acara dari data saat ini.
     * Dipanggil sekali saat berita acara dibuat (atau saat pertama dicetak untuk data lama).
     */
    public function buildSnapshot(StudentCounselingMinute $m): array
    {
        $m->loadMissing(['student.parents', 'student.addresses', 'violation.category', 'violation.academicYear', 'violation.semester']);
        $student = $m->student;
        $v       = $m->violation;

        // Kelas, wali kelas, jurusan, dan asrama dibekukan bersama snapshot (lihat StudentSnapshotIdentity)
        $identity = StudentSnapshotIdentity::build($student);

        $parents = $student?->parents ?? collect();
        $ortu = $parents->firstWhere('relationship', 'father')?->name
            ?: $parents->firstWhere('relationship', 'mother')?->name
            ?: $parents->first()?->name;

        $addresses = $student?->addresses ?? collect();
        $a      = $addresses->firstWhere('address_type', 'domicile') ?: $addresses->first();
        $alamat = $a ? implode(', ', array_filter([$a->address, $a->village, $a->district])) : null;

        return [
            'version'    => 1,
            'created_at' => now()->format('Y-m-d H:i:s'),
            'student'    => [
                'id'               => $student?->id,
                'name'             => $student?->name,
                'nisn'             => $student?->nisn,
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
            'violation' => $v ? [
                'id'          => $v->id,
                'category_id' => $v->category_id,
                'category'    => $v->category?->name,
                'point'       => $v->category?->point,
                'occurred_at' => $v->occurred_at ? Carbon::parse($v->occurred_at)->format('Y-m-d H:i:s') : null,
                'description' => $v->description,
            ] : null,
            'period'    => $this->snapshotPeriod($v),
            'signatories' => [
                'acknowledger' => $this->acknowledger, // Kepala Sekolah; kosong = tanda tangan basah
            ] + StudentSnapshotIdentity::signatories($identity, $ortu, $this->defaultCounselor),
        ] + $this->documentPart($m);
    }

    /**
     * Periode (tahun ajaran + semester) pelanggaran yang dibina; dipakai filter daftar berita acara.
     * Berita acara tanpa pelanggaran tidak punya periode.
     */
    public function snapshotPeriod($violation): ?array
    {
        if (!$violation) {
            return null;
        }

        return [
            'academic_year_id' => $violation->academic_year_id,
            'academic_year'    => $violation->academicYear?->name,
            'semester_id'      => $violation->semester_id,
            'semester'         => $violation->semester?->name,
        ];
    }

    /**
     * Bagian snapshot yang merupakan isi dokumen berita acara itu sendiri.
     * Bagian ini ikut diperbarui saat berita acara diedit; data siswa & pelanggaran tetap beku.
     */
    protected function documentPart(StudentCounselingMinute $m): array
    {
        return [
            'minute' => [
                'number'     => $m->document_number,
                'session_at' => $m->session_at ? Carbon::parse($m->session_at)->format('Y-m-d H:i:s') : null,
                'city'       => self::CITY,
                'status'     => $m->status,
            ],
            'content' => [
                'problem'   => $m->problem_description,
                'result'    => $m->counseling_result,
                'agreement' => $m->action_agreement,
            ],
        ];
    }

    protected function encode(array $snapshot): string
    {
        return json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function decodeSnapshot($raw): ?array
    {
        $s = json_decode((string) $raw, true);
        if (is_string($s)) {
            $s = json_decode($s, true);
        }

        return is_array($s) && ($s['version'] ?? null) === 1 ? $s : null;
    }

    public function freezeSnapshot(StudentCounselingMinute $m): StudentCounselingMinute
    {
        $m->updateQuietly(['snapshot' => $this->encode($this->buildSnapshot($m))]);

        return $m;
    }

    // Berita acara lama tanpa snapshot dibekukan saat pertama kali dicetak
    public function ensureSnapshot(StudentCounselingMinute $m): StudentCounselingMinute
    {
        return $this->decodeSnapshot($m->snapshot) ? $m : $this->freezeSnapshot($m);
    }

    protected function refreshDocumentPart(StudentCounselingMinute $m): void
    {
        $snapshot = $this->decodeSnapshot($m->snapshot);
        if (!$snapshot) {
            $this->freezeSnapshot($m);

            return;
        }

        $m->updateQuietly(['snapshot' => $this->encode($this->documentPart($m) + $snapshot)]);
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->model->rawPayloadInsert($request);
            // insert
            $insert = $this->model->create($payload);
            $this->freezeSnapshot($insert);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        return $this->model->find($id);
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);

            // Payload update
            $payload = $this->model->rawPayloadUpdate($request, $find);

            $find->update($payload);
            $this->refreshDocumentPart($find);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        $find = $this->model->find($id);


        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}