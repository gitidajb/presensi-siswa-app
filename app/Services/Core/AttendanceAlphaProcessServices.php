<?php

namespace App\Services\Core;

use App\Models\Core\Attendance;
use App\Models\Core\Person;
use App\Models\Core\SpecialSchedule;
use App\Models\Std\Student;
use App\Models\Sys\AcademicCalendar;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Job Alpa (dijalankan tiap menit oleh scheduler), terpisah dari presensi otomatis.
 *
 * Aturan:
 *  - Waktu Alpa dibentuk diatur oleh konstanta ALPHA_AFTER (ubah satu baris sesuai permintaan client):
 *      * AFTER_CHECKIN_CLOSED  : setelah absen masuk ditutup (lewat max_check_in).
 *                                Bila max_check_in kosong, sejak absen keluar mulai dibuka.
 *      * AFTER_CHECKOUT_CLOSED : setelah tidak ada aktivitas absen lagi, yaitu absen keluar ditutup
 *                                (lewat max_check_out). Bila max_check_out kosong, sejak jam pulang.
 *  - Siswa aktif yang tidak punya baris absensi hari itu dientri "Alpa"
 *    (check in/out kosong, method OTOMATIS, note kosong). Siswa yang sudah punya baris
 *    (Hadir, Izin, Sakit, Bebas, Alpa, dst.) tidak disentuh, sehingga aman dijalankan berulang.
 *  - Tanggal "Bebas Absen" (Kalender Akademik) tidak pernah dientri Alpa: siswa dientri
 *    "Bebas" dengan note "{nama} - dari {mulai} - {selesai}" kalender akademik.
 *  - Snapshot dan poin disinkronkan seperti presensi otomatis/manual.
 */
class AttendanceAlphaProcessServices extends AttendanceAutomaticProcessServices
{
    public const STATUS_ALPHA = 'Alpa';

    /** Alpa dibentuk setelah absen masuk ditutup. */
    public const AFTER_CHECKIN_CLOSED = 'checkin_closed';

    /** Alpa dibentuk setelah absen keluar ditutup (tidak ada aktivitas absen lagi). */
    public const AFTER_CHECKOUT_CLOSED = 'checkout_closed';

    /**
     * KONFIGURASI: kapan Alpa dibentuk.
     * Isi dengan self::AFTER_CHECKIN_CLOSED atau self::AFTER_CHECKOUT_CLOSED.
     */
    public const ALPHA_AFTER = self::AFTER_CHECKIN_CLOSED;

    /**
     * @return array{status:string, phase:?string, trigger:string, created:int, exempt:int, failed:int}
     */
    public function runAlpha(?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        $summary = [
            'status'  => 'skipped',
            'phase'   => null,
            'trigger' => $this->alphaAfter(),
            'created' => 0,
            'exempt'  => 0,
            'failed'  => 0,
        ];

        $institution = lembaga();
        if (!$institution) {
            $summary['status'] = 'no_institution';
            return $summary;
        }

        $today    = $now->toDateString();

        // Sementara: pada hari ada jadwal khusus (ujian) Alpa tidak dibentuk, karena job ini masih
        // membaca jadwal reguler dan bisa menandai siswa Alpa padahal jam ujiannya belum/tidak sama.
        if (SpecialSchedule::existsOn($institution->id, $today)) {
            $summary['status'] = 'special_schedule';
            return $summary;
        }

        $schedule = $this->scheduleFor($institution, $now);

        if (!$schedule || !$schedule->is_active) {
            $summary['status'] = 'no_schedule';
            return $summary;
        }

        $phase = (new ScanDashboardServices())->phase($schedule, $now)['key'];
        $summary['phase'] = $phase;

        if (!$this->isAlphaTime($schedule, $phase)) {
            $summary['status'] = 'not_closed';
            return $summary;
        }

        $persons = Person::query()
            ->where('referenceable_type', Student::class)
            ->where('status', 'active')
            ->whereIn('referenceable_id', Student::query()
                ->where('status', 'Aktif')
                ->where('school_institution_id', $institution->id)
                ->select('id'))
            ->whereNotIn('id', Attendance::query()->whereDate('date', $today)->select('person_id'))
            ->get(['id', 'code', 'referenceable_id']);

        if ($persons->isEmpty()) {
            $summary['status'] = 'done';
            return $summary;
        }

        $students = Student::with('classRoomLatest.class')
            ->whereIn('id', $persons->pluck('referenceable_id'))
            ->get()
            ->keyBy('id');

        $exemptions = AcademicCalendar::attendanceExemptionsOn($today);
        $this->useActiveAcademic();

        foreach ($persons as $person) {
            $student = $students->get($person->referenceable_id);
            if (!$student) {
                continue;
            }

            $classId = $student->classRoomLatest?->class_id;

            if (AcademicCalendar::isExempt($exemptions, $institution->id, $classId)) {
                $payload = $this->exemptPayload(AcademicCalendar::exemptionNote($exemptions, $institution->id, $classId));
                $exempt  = true;
            } else {
                $payload = [
                    'status'               => self::STATUS_ALPHA,
                    'status_in'            => null,
                    'status_out'           => null,
                    'check_in'             => null,
                    'check_out'            => null,
                    'late_duration'        => null,
                    'early_leave_duration' => null,
                    'note'                 => null,
                ];
                $exempt = false;
            }

            try {
                $this->saveRecord(null, $payload, $person, $student, $institution, $schedule, $today);
                $summary['created']++;
                if ($exempt) {
                    $summary['exempt']++;
                }
            } catch (\Throwable $e) {
                $summary['failed']++;
                Log::error('Job Alpa gagal', [
                    'person_id'  => $person->id,
                    'student_id' => $student->id,
                    'message'    => $e->getMessage(),
                ]);
            }
        }

        $summary['status'] = 'done';

        // Log ringkas hanya bila ada pekerjaan (job jalan tiap menit, hindari log berisik)
        if ($summary['created'] + $summary['failed'] > 0) {
            Log::info('Job Alpa dijalankan', $summary + ['at' => $now->toDateTimeString()]);
        }

        return $summary;
    }

    /** Nilai ALPHA_AFTER yang valid (selain itu dianggap AFTER_CHECKOUT_CLOSED). */
    protected function alphaAfter(): string
    {
        return self::ALPHA_AFTER === self::AFTER_CHECKIN_CLOSED
            ? self::AFTER_CHECKIN_CLOSED
            : self::AFTER_CHECKOUT_CLOSED;
    }

    /**
     * Apakah sekarang sudah waktunya membentuk Alpa menurut ALPHA_AFTER.
     * $phase = kunci fase dari ScanDashboardServices::phase().
     */
    protected function isAlphaTime($schedule, string $phase): bool
    {
        if ($this->alphaAfter() === self::AFTER_CHECKIN_CLOSED) {
            // Absen masuk sudah ditutup: fase checkin_closed dan semua fase sesudahnya.
            // (Tanpa max_check_in, fase checkin_closed tidak ada; Alpa dibentuk sejak fase check out.)
            return in_array($phase, ['checkin_closed', 'checkout_early', 'checkout', 'done'], true);
        }

        // Absen keluar ditutup: fase done, atau (tanpa max_check_out) sejak fase check out.
        return $phase === 'done' || (!$schedule->max_check_out && $phase === 'checkout');
    }
}