<?php

namespace App\Services\Edu;

use App\Models\Configs;
use App\Models\Core\Attendance;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Std\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Poin absensi siswa -> edu_student_point_transactions (riwayat) + edu_student_points (rekap).
 *
 * Aturan poin dibaca dari tabel configs (0 = tidak ada poin):
 *
 *  Pelanggaran (menambah violation_points, transaksi negatif)
 *   - absensi_violation_alpa       status Alpa
 *   - absensi_violation_late       status Lambat, check in SETELAH batas toleransi (terlambat)
 *   - absensi_violation_tolerance  status Lambat, check in antara start_time s/d tolerance_time
 *   - absensi_violation_early      check out lebih awal dari jam pulang (early_leave_duration terisi)
 *
 *  Prestasi (menambah reward_points, transaksi positif)
 *   - absensi_achievement_in_ontime   status Hadir (check in tepat waktu)
 *   - absensi_achievement_out_ontime  check out tepat waktu / setelah jam pulang
 *
 * Satu absensi punya transaksi check in dan check out yang terpisah, dibedakan lewat source_key
 * (check_in / check_out); source_type = Attendance, source_id = id absensi (core_attendances.id).
 *
 * sync() menghitung ulang SEMUA poin sebuah absensi dari datanya saat ini, jadi aman dipanggil
 * berulang kali (scan masuk, scan keluar, edit manual): transaksi yang masih berlaku diperbarui,
 * yang tidak berlaku lagi dihapus, rekap poin disesuaikan selisihnya.
 */
class AttendancePointServices
{
    /** kind => [source_type, nama config, arah]  (arah: violation | reward) */
    public const RULES = [
        'alpa'          => [Attendance::class,       'absensi_violation_alpa',          'violation'],
        'late'          => [Attendance::class,       'absensi_violation_late',          'violation'],
        'tolerance'     => [Attendance::class,  'absensi_violation_tolerance',     'violation'],
        'early'         => [Attendance::class,      'absensi_violation_early',         'violation'],
        'in_ontime'     => [Attendance::class,  'absensi_achievement_in_ontime',   'reward'],
        'out_ontime'    => [Attendance::class, 'absensi_achievement_out_ontime', 'reward'],
    ];

    /**
     * kind => source_key. Satu absensi bisa punya transaksi terpisah:
     *  - check_in  : alpa / late / tolerance / in_ontime
     *  - check_out : early / out_ontime
     * Poin masing-masing bisa + (prestasi) atau - (pelanggaran).
     */
    public const KEYS = [
        'alpa'       => 'check_in',
        'late'       => 'check_in',
        'tolerance'  => 'check_in',
        'in_ontime'  => 'check_in',
        'early'      => 'check_out',
        'out_ontime' => 'check_out',
    ];

    /** Hitung ulang poin satu absensi dan simpan ke transaksi + rekap. */
    public function sync(Attendance $attendance): void
    {
        DB::transaction(function () use ($attendance) {
            // Ambil ulang: relasi snapshot bisa berubah setelah edit.
            $attendance = Attendance::withTrashed()
                ->with(['person', 'studentSnapshot', 'academicYearSnapshot', 'semesterSnapshot', 'scheduleSnapshot', 'schedule'])
                ->find($attendance->id);

            if (!$attendance) {
                return;
            }

            $studentId = $this->studentId($attendance);
            $desired   = ($studentId && !$attendance->trashed()) ? $this->desired($attendance) : [];

            // dikelompokkan per source_key; transaksi lama (source_key kosong) dihapus lalu dibuat ulang per check_in/check_out
            $existing = $this->existingTransactions($attendance->id)->groupBy(fn ($row) => (string) $row->source_key);

            // 1. Transaksi yang tidak berlaku lagi (atau dobel) -> kembalikan poin, hapus.
            foreach ($existing as $key => $rows) {
                $keep = ($key !== '' && isset($desired[$key])) ? $rows->first() : null;
                foreach ($rows as $row) {
                    if ($keep && $row->is($keep)) {
                        continue;
                    }
                    $this->reverse($row);
                }
            }

            // 2. Transaksi yang berlaku -> buat / perbarui.
            foreach ($desired as $key => $d) {
                $delta = $d['direction'] === 'violation' ? -$d['points'] : $d['points'];
                $attrs = [
                    'school_institution_id' => $attendance->school_institution_id,
                    'academic_year_id'      => $attendance->academicYearSnapshot?->academic_year_id,
                    'semester_id'           => $attendance->semesterSnapshot?->semester_id,
                    'student_id'            => $studentId,
                    'classroom_id'          => $attendance->studentSnapshot?->student?->classRoomLatest?->id,
                    'title'                 => $d['title'],
                    'description'           => $d['description'],
                    'points_delta'          => $delta,
                    'occurred_at'           => $d['occurred_at']->format('Y-m-d H:i:s'),
                ];

                $trx = optional($existing->get($key))->first();

                if (!$trx) {
                    StudentPointTransaction::create($attrs + ['source_type' => Attendance::class, 'source_key' => $key, 'source_id' => $attendance->id]);
                    $this->adjustRecap($attrs, $delta, +1);
                    continue;
                }

                $trx->fill($attrs);
                if (!$trx->isDirty()) {
                    continue;
                }

                // Poin / siswa / periode berubah: tarik poin lama dari rekap lamanya, tambahkan ke rekap baru.
                $changesRecap = $trx->isDirty(['school_institution_id', 'academic_year_id', 'semester_id', 'student_id', 'points_delta']);
                $old = $trx->getOriginal();
                $trx->save();

                if ($changesRecap) {
                    $this->adjustRecap($old, (int) $old['points_delta'], -1);
                    $this->adjustRecap($attrs, $delta, +1);
                }
            }
        });
    }

    /** Hapus semua poin sebuah absensi (dipakai saat absensi dihapus). */
    public function revoke(int $attendanceId): void
    {
        DB::transaction(function () use ($attendanceId) {
            foreach ($this->existingTransactions($attendanceId) as $row) {
                $this->reverse($row);
            }
        });
    }

    // ------------------------------------------------------------------
    // PERHITUNGAN
    // ------------------------------------------------------------------

    /** @return array<string, array{points:int, direction:string, occurred_at:Carbon, title:string, description:string}> keyed by source_key (check_in / check_out) */
    protected function desired(Attendance $a): array
    {
        $names  = array_column(self::RULES, 1);
        $config = Configs::whereIn('name', $names)->pluck('value', 'name');

        $result = [];
        $add = function (string $kind, Carbon $at) use (&$result, $config, $a) {
            [, $name, $direction] = self::RULES[$kind];
            $points = max(0, (int) ($config[$name] ?? 0));
            if ($points > 0) {
                $result[self::KEYS[$kind]] = [
                    'points'      => $points,
                    'direction'   => $direction,
                    'occurred_at' => $at,
                    'title'       => $this->title($kind, $a),
                    'description' => $this->describe($kind, $a, $at),
                ];
            }
        };

        $date     = Carbon::parse($a->date)->startOfDay();
        $checkIn  = $a->check_in ? Carbon::parse($a->check_in) : null;
        $checkOut = $a->check_out ? Carbon::parse($a->check_out) : null;

        if ($a->status === 'Alpa') {
            $add('alpa', $date);
        } elseif ($a->status === 'Hadir' && $checkIn) {
            // status = keberadaan; jenis poin check in ditentukan status_in (On time / Toleransi / Lambat).
            $add(match (strtolower(trim((string) $a->status_in))) {
                'lambat'    => 'late',
                'toleransi' => 'tolerance',
                default     => 'in_ontime',
            }, $checkIn);
        }

        // Jenis poin check out ditentukan status_out (On time / Lebih Awal).
        if ($checkOut && $a->status === 'Hadir') {
            $add(strtolower(trim((string) $a->status_out)) === 'lebih awal' ? 'early' : 'out_ontime', $checkOut);
        }

        return $result;
    }

    /** Judul transaksi (otomatis), mis. "Check In Terlambat", "Check Out Lebih Awal". */
    protected function title(string $kind, Attendance $a): string
    {
        return match ($kind) {
            'alpa'       => 'Alpa',
            'late'       => 'Check In Terlambat',
            'tolerance'  => 'Check In Terlambat (Toleransi)',
            'in_ontime'  => 'Check In Tepat Waktu',
            'early'      => 'Check Out Lebih Awal',
            'out_ontime' => 'Check Out Tepat Waktu',
            default      => 'Absensi',
        };
    }

    /**
     * Keterangan transaksi (otomatis): status + durasi (bila ada) + waktu kejadian, mis.
     *  Check In (Terlambat 00:10:00) 18/11/2026 19:25:00
     *  Check Out (Lebih Awal 00:10:00) 18/11/2026 19:25:00
     *  Check In (Tepat Waktu) 18/11/2026 07:00:00
     *  Alpa 18/11/2026
     */
    protected function describe(string $kind, Attendance $a, Carbon $at): string
    {
        $clock = fn ($time) => $time ? Carbon::parse($time)->format('H:i:s') : null;
        $part  = fn (string $label, ?string $duration = null) => '(' . trim($label . ' ' . $duration) . ')';

        $label = match ($kind) {
            'late'       => 'Check In ' . $part('Terlambat', $clock($a->late_duration)),
            'tolerance'  => 'Check In ' . $part('Toleransi', $clock($a->late_duration)),
            'in_ontime'  => 'Check In ' . $part('Tepat Waktu'),
            'early'      => 'Check Out ' . $part('Lebih Awal', $clock($a->early_leave_duration)),
            'out_ontime' => 'Check Out ' . $part('Tepat Waktu'),
            default      => 'Alpa',
        };

        return $label . ' ' . ($kind === 'alpa'
            ? Carbon::parse($a->date)->format('d/m/Y')
            : $at->format('d/m/Y H:i:s'));
    }

    protected function seconds($time): ?int
    {
        if (!$time) {
            return null;
        }
        [$h, $m, $s] = array_pad(explode(':', (string) $time), 3, 0);

        return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
    }

    protected function studentId(Attendance $a): ?int
    {
        $person = $a->person;

        return ($person && $person->referenceable_type === Student::class)
            ? (int) $person->referenceable_id
            : null;
    }

    // ------------------------------------------------------------------
    // TRANSAKSI & REKAP
    // ------------------------------------------------------------------

    protected function existingTransactions(int $attendanceId)
    {
        return StudentPointTransaction::withoutGlobalScope('school_institution')
            ->whereIn('source_type', array_column(self::RULES, 0))
            ->where('source_id', $attendanceId)
            ->orderBy('id')
            ->get();
    }

    /** Tarik poin transaksi dari rekapnya, lalu hapus transaksinya. */
    protected function reverse(StudentPointTransaction $row): void
    {
        $this->adjustRecap($row->getAttributes(), (int) $row->points_delta, -1);
        $row->delete();
    }

    /**
     * Tambah ($sign = +1) atau tarik ($sign = -1) poin pada rekap siswa di periodenya.
     * delta < 0 -> violation_points, delta > 0 -> reward_points (selalu disimpan positif, tidak pernah < 0).
     */
    protected function adjustRecap(array $scope, int $delta, int $sign): void
    {
        if ($delta === 0) {
            return;
        }

        // Kunci rekap = unique key tabel (edu_student_points_unique_period): lembaga + tahun ajaran + semester + siswa.
        // classroom_id BUKAN bagian kunci: siswa yang pindah kelas tetap memakai rekap periode yang sama.
        $keys = [
            'school_institution_id' => $scope['school_institution_id'],
            'academic_year_id'      => $scope['academic_year_id'] ?? null,
            'semester_id'           => $scope['semester_id'] ?? null,
            'student_id'            => $scope['student_id'],
        ];
        $column = $delta < 0 ? 'violation_points' : 'reward_points';

        // withTrashed: baris rekap yang pernah di-soft-delete tetap memakan unique key, jadi dipulihkan, bukan dibuat ulang.
        $recap = StudentPoint::withoutGlobalScope('school_institution')->withTrashed()->where($keys)->lockForUpdate()->first();

        if (!$recap) {
            if ($sign < 0) {
                return;
            }
            $recap = StudentPoint::withoutGlobalScope('school_institution')->create($keys + [
                'classroom_id'     => $scope['classroom_id'] ?? null,
                'reward_points'    => 0,
                'violation_points' => 0,
                'is_active'        => true,
            ]);
        } elseif ($recap->trashed()) {
            if ($sign < 0) {
                return;
            }
            $recap->restore();
        }

        // Rekap lama tanpa classroom_id diisi dengan kelas transaksi ini.
        if (!$recap->classroom_id && !empty($scope['classroom_id'])) {
            $recap->classroom_id = $scope['classroom_id'];
        }

        $recap->{$column} = max(0, (int) $recap->{$column} + ($sign * abs($delta)));
        $recap->save();
    }
}