<?php

namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Models\Edu\SpRule;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentSpLetter;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Services\Edu\StudentSpLetterServices;

/**
 * Koreksi absensi dari halaman Summary Detail.
 *
 * - Koreksi memakai alur edit manual (AttendanceManualServices::update): semua field bisa diubah,
 *   poin absensi dihitung ulang otomatis, dan baris menjadi method MANUAL (tidak ditimpa job otomatis).
 * - Alasan koreksi (opsional, tanpa riwayat) ditambahkan ke keterangan absensi.
 * - Draf SP TIDAK dicabut otomatis: setelah koreksi, modal menampilkan peringatan berisi surat SP siswa
 *   pada semester terkait beserta poin pelanggaran terbaru, lalu user memilih mencabutnya secara manual (wajib disertai alasan, tersimpan di timeline surat).
 *   Hanya surat berstatus draft (belum terbit) yang bisa dicabut dari sini.
 *
 * Pengecekan SP yang sama juga dipakai edit di halaman std-attendance lewat updateWithSp():
 * bila siswa / tahun ajaran / semester absensi berubah, siswa & periode LAMA ikut dicek (`sp_previous`).
 */
class AttendanceCorrectionServices
{
    use ResponderHelper;

    protected const NOTE_MAX = 500;

    protected AttendanceManualServices $manual;

    public function __construct()
    {
        $this->manual = new AttendanceManualServices();
    }

    /** Simpan koreksi lalu kembalikan ringkasan SP siswa untuk peringatan. */
    public function correct($request, $id)
    {
        $reason = trim((string) $request->input('correction_reason'));
        if ($reason !== '') {
            $suffix = 'Koreksi: ' . $reason;
            $note   = trim((string) $request->input('note'));
            $merged = $note === '' ? $suffix : $note . ' | ' . $suffix;

            // note dibatasi 500 karakter oleh AttendanceRequest: potong bagian alasan, bukan keterangan asli
            if (mb_strlen($merged) > self::NOTE_MAX) {
                $merged = mb_substr($merged, 0, self::NOTE_MAX - 1) . '…';
            }
            $request->merge(['note' => $merged]);
        }

        return $this->updateWithSp($request, $id, 'Koreksi berhasil disimpan.');
    }

    /**
     * Edit absensi (alur manual) + ringkasan SP yang terdampak.
     *
     * Respons sukses membawa:
     *  - sp          : SP siswa & periode SESUDAH edit
     *  - sp_previous : SP siswa & periode SEBELUM edit, hanya bila siswa / tahun ajaran / semester berubah
     */
    public function updateWithSp($request, $id, string $message = 'Data absensi berhasil diperbarui.')
    {
        // kondisi sebelum edit (untuk mendeteksi pindah siswa / periode)
        $before = $this->manual->edit($id);

        $result = $this->manual->update($request, $id);
        $body   = $result->getData(true);

        if (empty($body['status'])) {
            return $result;
        }

        $studentId = (int) $request->input('student_id');
        $ayId      = $request->input('academic_year_id') ?: AcademicYear::where('status', 'Active')->value('id');
        $semId     = $request->input('semester_id') ?: Semester::where('status', 'Active')->value('id');

        $other = ['sp' => $this->spOverview($studentId, $ayId, $semId)];

        $movedStudent = (int) ($before['student_id'] ?? 0) !== $studentId;
        $movedPeriod  = (int) ($before['academic_year_id'] ?? 0) !== (int) $ayId
            || (int) ($before['semester_id'] ?? 0) !== (int) $semId;

        if (!empty($before['student_id']) && ($movedStudent || $movedPeriod)) {
            $other['sp_previous'] = $this->spOverview((int) $before['student_id'], $before['academic_year_id'] ?? null, $before['semester_id'] ?? null);
        }

        return $this->responseSuccess(200, $message, $body['data'] ?? null, $other);
    }

    /**
     * Surat SP siswa pada periode (kosong = tahun ajaran & semester aktif) + poin pelanggaran saat ini.
     * Surat berstatus dicabut (revoked) ikut ditampilkan beserta alasan pencabutannya (revoked_note).
     */
    public function spOverview(int $studentId, $academicYearId = null, $semesterId = null): array
    {
        $academicYearId = $academicYearId ?: AcademicYear::where('status', 'Active')->value('id');
        $semesterId     = $semesterId ?: Semester::where('status', 'Active')->value('id');

        $points = StudentPoint::query()
            ->where('student_id', $studentId)
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->where('is_active', true)
            ->first();

        $letters = StudentSpLetter::query()
            ->with(['spRule:id,code,name,point,sp_level', 'statuses'])
            ->where('student_id', $studentId)
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->whereIn('status', ['draft', 'published', 'acknowledged', 'revoked'])
            ->orderBy('id')
            ->get()
            ->map(function ($l) {
                // alasan pencabutan = catatan status revoked terakhir di timeline surat
                $revoked = $l->status === 'revoked' ? $l->statuses->where('status', 'revoked')->last() : null;

                return [
                    'id'            => $l->id,
                    'status'        => $l->status,
                    'status_label'  => ['draft' => 'Draf', 'published' => 'Diterbitkan', 'acknowledged' => 'Diterima', 'revoked' => 'Dicabut'][$l->status] ?? $l->status,
                    'letter_number' => $l->letter_number,
                    'name'          => $l->spRule?->name ?? $l->spRule?->code ?? 'SP',
                    'point'         => (int) ($l->spRule?->point ?? 0),
                    'can_revoke'    => $l->status === 'draft',
                    'revoked_note'  => $revoked?->note,
                    'revoked_at'    => $revoked?->created_at?->format('d/m/Y H:i'),
                ];
            })
            ->values();

        $violationPoints = (int) ($points?->violation_points ?? 0);

        return [
            'student_id'       => $studentId,
            'student_name'     => Student::withoutGlobalScopes()->whereKey($studentId)->value('name'),
            'violation_points' => $violationPoints,
            'letters'          => $letters,
            'pending_rule'     => $this->pendingRule($studentId, $violationPoints, $academicYearId, $semesterId),
        ];
    }

    /**
     * Aturan SP tertinggi yang poinnya sudah tercapai tetapi belum punya surat sama sekali pada periode itu
     * (surat terhapus dihitung ada, surat revoked TIDAK dihitung; sama seperti StudentSpLetterServices::generateDraft).
     * Surat ini akan dibuat oleh job terjadwal, bukan di sini.
     */
    protected function pendingRule(int $studentId, int $violationPoints, $academicYearId, $semesterId): ?array
    {
        if ($violationPoints <= 0) {
            return null;
        }

        $rule = SpRule::where('is_active', true)
            ->where('point', '>', 0)
            ->where('point', '<=', $violationPoints)
            ->orderByDesc('point')
            ->first();

        if (!$rule) {
            return null;
        }

        $exists = StudentSpLetter::withTrashed()
            ->where('student_id', $studentId)
            ->where('sp_rule_id', $rule->id)
            ->where('status', '!=', 'revoked')
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->exists();

        return $exists ? null : [
            'id'    => $rule->id,
            'name'  => $rule->name ?: $rule->code,
            'point' => (int) $rule->point,
        ];
    }

    /**
     * Cabut manual satu surat SP (status revoked) beserta alasannya. Hanya draf (belum terbit).
     * Alasan wajib; tersimpan di timeline surat (edu_student_sp_letter_statuses).
     * Surat revoked tidak dihitung job otomatis: bila poin masih memenuhi syarat, draf baru dapat dibuat.
     */
    public function revokeSpLetter($letterId, ?string $note = null)
    {
        $letter = StudentSpLetter::findOrFail($letterId);

        if ($letter->status !== 'draft') {
            return $this->responseFailed('Hanya surat berstatus draf (belum terbit) yang dapat dicabut dari sini.', 400);
        }

        $letter = (new StudentSpLetterServices())->revoke($letter->id, $note);

        return $this->responseSuccess(200, 'Draf SP berhasil dicabut.', ['id' => $letter->id, 'status' => $letter->status]);
    }
}