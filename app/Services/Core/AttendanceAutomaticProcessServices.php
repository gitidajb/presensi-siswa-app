<?php

namespace App\Services\Core;

use App\Models\Core\Attendance;
use App\Models\Core\AttendanceAutomatic;
use App\Models\Core\AttendanceAutomaticPerson;
use App\Models\Core\AttendanceSchedule;
use App\Models\Core\SpecialSchedule;
use App\Models\Core\Person;
use App\Models\Std\Student;
use App\Models\Sys\AcademicCalendar;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Services\Edu\AttendancePointServices;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Presensi otomatis (dijalankan tiap menit oleh scheduler).
 *
 * Mengikuti pola Std\AttendanceManualServices: absensi ditulis langsung ke core_attendances,
 * memakai ulang logika snapshot Core\AttendanceServices, lalu poin disinkronkan lewat
 * AttendancePointServices.
 *
 * Aturan:
 *  - Hanya grup Presensi Otomatis aktif; peserta bertipe Student berstatus Aktif.
 *  - Grup hanya berjalan bila hari ini berada dalam rentang start_date - end_date (keduanya opsional,
 *    kosong = tanpa batas) dan hari ini termasuk hari aktif grup (Senin - Minggu).
 *  - Status yang dientri mengikuti status grup:
 *      Hadir  : check in = start_time (On Time); check out = end_time (status_out On Time) langsung
 *               dibuat bersamaan dengan check in (bila jadwal punya end_time).
 *      Lambat : status Hadir dengan status_in "Lambat"; check in = tolerance_time jadwal
 *               (bila kosong = start_time), dientri setelah jam tersebut tercapai;
 *               check out = end_time (On Time) dibuat bersamaan.
 *      Izin   : status Izin tanpa check in/out.
 *      Bebas  : status Bebas tanpa check in/out.
 *    Bila siswa ada di beberapa grup yang berlaku hari itu, status & keterangan mengikuti grup yang
 *    dibuat paling akhir (created_at terbaru).
 *  - Jadwal absensi hari ini (tipe ATTN) menjadi acuan. Jam masuk = start_time dan jam pulang = end_time,
 *    sehingga status_in dan status_out selalu "On Time"; method = "OTOMATIS".
 *  - Mulai start_time : absensi dibuat (Hadir, check in).
 *  - Mulai end_time   : check out diisi. Bila job baru jalan setelah end_time, check in & check out
 *    langsung diisi bersamaan.
 *  - Baris yang dikelola job hanya: belum ada baris, baris method OTOMATIS, atau baris Alpa hasil job
 *    harian (method JOBS/kosong). Izin, Sakit, Alpa manual, dan absensi hasil scan/manual tidak diubah.
 *  - Siswa pada tanggal "Bebas Absen" (Kalender Akademik) tetap dientri dengan status "Bebas",
 *    tanpa check in/out, dan note berisi "{nama} - dari {mulai} - {selesai}" kalender akademik yang berlaku.
 *  - Absensi hadir otomatis memakai note "{nama grup} - mulai dari {tanggal siswa masuk grup}"
 *    (beberapa grup digabung dengan "; "); note ikut diperbarui bila grup/keanggotaan berubah.
 *  - Aman dijalankan berulang.
 */
class AttendanceAutomaticProcessServices extends AttendanceServices
{
    public const METHOD = 'OTOMATIS';

    public const STATUS_EXEMPT = 'Bebas';

    protected const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * @return array{status:string, stage:?string, candidates:int, created:int, updated:int, failed:int, exempt:int}
     */
    public function run(?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        $summary = [
            'status'         => 'skipped',
            'stage'          => null,
            'candidates'     => 0,
            'created'        => 0,
            'updated'        => 0,
            'failed'         => 0,
            'exempt'         => 0,
        ];

        // Sama seperti job Alpa & absensi manual: lembaga aktif.
        $institution = lembaga();
        if (!$institution) {
            $summary['status'] = 'no_institution';
            return $summary;
        }

        $today    = $now->toDateString();

        // Sementara: pada hari ada jadwal khusus (ujian) presensi otomatis tidak berjalan,
        // karena masih membaca jadwal reguler. Diselesaikan bersama penyesuaian job Alpa.
        if (SpecialSchedule::existsOn($institution->id, $today)) {
            $summary['status'] = 'special_schedule';
            return $summary;
        }

        $schedule = $this->scheduleFor($institution, $now);

        if (!$schedule || !$schedule->is_active || !$schedule->start_time) {
            $summary['status'] = 'no_schedule';
            return $summary;
        }

        $startTime = Carbon::parse($schedule->start_time)->format('H:i:s');
        $endTime   = $schedule->end_time ? Carbon::parse($schedule->end_time)->format('H:i:s') : null;
        $nowSec    = $now->secondsSinceMidnight();

        if ($nowSec < $this->toSeconds($startTime)) {
            $summary['status'] = 'before_start';
            return $summary;
        }

        $stage = ($endTime && $nowSec >= $this->toSeconds($endTime)) ? 'out' : 'in';
        $summary['stage'] = $stage;

        $dayName = self::DAYS[$now->dayOfWeek];

        // Peserta dari semua grup aktif pada lembaga ini yang berlaku hari ini
        // (dalam rentang tanggal & hari aktif), beserta nama grup untuk keterangan
        $memberships = AttendanceAutomaticPerson::query()
            ->where('referenceable_type', Student::class)
            ->whereHas('automatic', function ($q) use ($institution, $today) {
                $q->withoutGlobalScope('school_institution')
                  ->where('is_active', true)
                  ->where('school_institution_id', $institution->id)
                  ->where(fn ($w) => $w->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
                  ->where(fn ($w) => $w->whereNull('end_date')->orWhereDate('end_date', '>=', $today));
            })
            ->with(['automatic' => fn ($q) => $q->withoutGlobalScope('school_institution')])
            ->get(['id', 'group_id', 'referenceable_id', 'created_at'])
            ->filter(fn ($m) => $m->automatic && $m->automatic->runsOnDay($dayName));

        $studentIds = $memberships->pluck('referenceable_id')->unique()->values();

        // Rencana per siswa: bila ada beberapa grup yang berlaku hari ini, status dan keterangan
        // mengikuti grup yang DIBUAT TERAKHIR (created_at terbaru, lalu id terbesar).
        // Keterangan: "{nama grup} - mulai dari {tgl siswa masuk grup}"
        $plans = $memberships->groupBy('referenceable_id')->map(function ($items) {
            $latest = $items
                ->sort_orderByDesc(fn ($m) => [$m->automatic->created_at?->getTimestamp() ?? 0, $m->automatic->id])
                ->first();

            return [
                'status' => $latest->automatic->status ?: 'Hadir',
                'note'   => Str::limit($this->noteText($latest->automatic->name, $latest->created_at), 500, '') ?: null,
            ];
        });

        if ($studentIds->isEmpty()) {
            $summary['status'] = 'no_participants';
            return $summary;
        }

        $students = Student::with('classRoomLatest.class')
            ->whereIn('id', $studentIds)
            ->where('status', 'Aktif')
            ->where('school_institution_id', $institution->id)
            ->get()
            ->keyBy('id');

        $persons = Person::query()
            ->where('referenceable_type', Student::class)
            ->whereIn('referenceable_id', $students->keys())
            ->where('status', 'active')
            ->get(['id', 'code', 'referenceable_id']);

        $attendances = Attendance::query()
            ->whereDate('date', $today)
            ->whereIn('person_id', $persons->pluck('id'))
            ->get()
            ->keyBy('person_id');

        $exemptions = AcademicCalendar::attendanceExemptionsOn($today);

        $this->useActiveAcademic();

        foreach ($persons as $person) {
            $student = $students->get($person->referenceable_id);
            $row     = $attendances->get($person->id);
            $plan    = $plans->get($person->referenceable_id);

            if (!$student || !$plan || !$this->isManaged($row)) {
                continue;
            }

            $classId = $student->classRoomLatest?->class_id;

            if (AcademicCalendar::isExempt($exemptions, $institution->id, $classId)) {
                // Kalender Akademik "Bebas Absen" mengalahkan status grup: satu entri "Bebas"
                // (tanpa check in/out) + note dari kalender.
                $payload = $this->exemptPayload(AcademicCalendar::exemptionNote($exemptions, $institution->id, $classId));
                $exempt  = true;
            } else {
                $payload = $this->payloadFor($plan['status'], $plan['note'], $today, $startTime, $endTime, $nowSec, $schedule);
                $exempt  = $plan['status'] === self::STATUS_EXEMPT;

                // Belum waktunya (mis. Lambat sebelum tolerance_time)
                if ($payload === null) {
                    continue;
                }
            }

            // Sudah sesuai (aman dijalankan berulang); keterangan/status ikut diperbarui bila grup berubah
            if ($row && $this->sameAsRow($row, $payload)) {
                continue;
            }

            $summary['candidates']++;
            if ($exempt) {
                $summary['exempt']++;
            }

            try {
                $this->saveRecord($row, $payload, $person, $student, $institution, $schedule, $today);

                $row ? $summary['updated']++ : $summary['created']++;
            } catch (\Throwable $e) {
                $summary['failed']++;
                Log::error('Presensi otomatis gagal', [
                    'person_id'  => $person->id,
                    'student_id' => $student->id,
                    'message'    => $e->getMessage(),
                ]);
            }
        }

        $summary['status'] = 'done';

        // Log ringkas hanya bila ada pekerjaan (job jalan tiap menit, hindari log berisik)
        if ($summary['created'] + $summary['updated'] + $summary['failed'] > 0) {
            Log::info('Presensi otomatis dijalankan', $summary + ['at' => $now->toDateTimeString()]);
        }

        return $summary;
    }

    /**
     * Payload absensi menurut status grup. Null bila belum waktunya dientri.
     */
    protected function payloadFor(string $status, ?string $note, string $today, string $startTime, ?string $endTime, int $nowSec, AttendanceSchedule $schedule): ?array
    {
        if ($status === self::STATUS_EXEMPT) {
            return $this->exemptPayload($note);
        }

        if ($status === 'Izin') {
            return [
                'status'               => 'Izin',
                'status_in'            => null,
                'status_out'           => null,
                'check_in'             => null,
                'check_out'            => null,
                'late_duration'        => null,
                'early_leave_duration' => null,
                'note'                 => $note,
            ];
        }

        // Hadir (On Time) atau Lambat
        $inTime   = $startTime;
        $statusIn = 'On Time';
        $late     = null;

        if ($status === 'Lambat') {
            $inTime = $schedule->tolerance_time
                ? Carbon::parse($schedule->tolerance_time)->format('H:i:s')
                : $startTime;

            if ($this->toSeconds($inTime) < $this->toSeconds($startTime)) {
                $inTime = $startTime;
            }
            if ($nowSec < $this->toSeconds($inTime)) {
                return null;
            }

            $statusIn = 'Lambat';
            $seconds  = $this->toSeconds($inTime) - $this->toSeconds($startTime);
            $late     = $seconds > 0 ? $this->secondsToTime($seconds) : null;
        }

        $payload = [
            'status'               => 'Hadir',
            'status_in'            => $statusIn,
            'status_out'           => $endTime ? 'On Time' : null,
            'check_in'             => "{$today} {$inTime}",
            'check_out'            => $endTime ? "{$today} {$endTime}" : null,
            'late_duration'        => $late,
            'early_leave_duration' => null,
            'note'                 => $note,
        ];

        return $payload;
    }

    /** Apakah baris absensi sudah sama dengan payload (kolom status, jam, dan keterangan). */
    protected function sameAsRow(Attendance $row, array $payload): bool
    {
        $norm = function ($key, $value) {
            if (in_array($key, ['check_in', 'check_out'], true)) {
                return $value ? Carbon::parse($value)->format('Y-m-d H:i:s') : null;
            }

            return ($value === '' || $value === null) ? null : (string) $value;
        };

        foreach (['status', 'status_in', 'status_out', 'check_in', 'check_out', 'note'] as $key) {
            if ($norm($key, $row->{$key}) !== $norm($key, $payload[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /** Jadwal absensi (tipe ATTN) untuk hari pada $now di lembaga tersebut. */
    protected function scheduleFor($institution, Carbon $now): ?AttendanceSchedule
    {
        return AttendanceSchedule::where('school_institution_id', $institution->id)
            ->whereHas('scheduleType', fn ($q) => $q->where('code', 'ATTN'))
            ->where('day_of_week', self::DAYS[$now->dayOfWeek])
            ->first();
    }

    /** Tahun ajaran & semester aktif untuk snapshot. */
    protected function useActiveAcademic(): void
    {
        $this->activeAcademic = [
            'year'     => AcademicYear::where('status', 'Active')->first() ?: false,
            'semester' => Semester::where('status', 'Active')->first() ?: false,
        ];
    }

    /** Payload baris berstatus "Bebas" (tanpa check in/out) dengan note dari Kalender Akademik. */
    protected function exemptPayload(?string $note): array
    {
        return [
            'status'               => self::STATUS_EXEMPT,
            'status_in'            => null,
            'status_out'           => null,
            'check_in'             => null,
            'check_out'            => null,
            'late_duration'        => null,
            'early_leave_duration' => null,
            'note'                 => $note,
        ];
    }

    /** Simpan (buat/ubah) baris absensi + snapshot + sinkron poin dalam satu transaksi. */
    protected function saveRecord(?Attendance $row, array $payload, $person, $student, $institution, $schedule, string $today): void
    {
        DB::transaction(function () use ($row, $payload, $person, $student, $institution, $schedule, $today) {
            if ($row) {
                $row->fill($payload + [
                    'schedule_id' => $schedule->id,
                    'method'      => self::METHOD,
                ])->save();
                $attendance = $row;
            } else {
                $attendance = Attendance::create($payload + [
                    'school_institution_id' => $institution->id,
                    'person_id'             => $person->id,
                    'schedule_id'           => $schedule->id,
                    'date'                  => $today,
                    'method'                => self::METHOD,
                ]);
            }

            $this->saveAttendanceSnapshots($attendance, $student, $schedule);

            // Poin absensi dihitung ulang (konsisten dengan absensi manual).
            (new AttendancePointServices())->sync($attendance);
        });
    }

    /**
     * Baris yang boleh dikelola job: belum ada, hasil job ini (OTOMATIS),
     * atau Alpa bawaan job harian. Izin/Sakit/Alpa manual dan absensi scan/manual tidak disentuh.
     */
    protected function isManaged(?Attendance $row): bool
    {
        if (!$row) {
            return true;
        }
        if ($row->method === self::METHOD) {
            return true;
        }

        return $row->status === 'Alpa' && in_array($row->method, [null, 'JOBS'], true);
    }

    /** Teks keterangan absensi: "{nama grup} - mulai dari {tanggal siswa masuk grup}". */
    protected function noteText($name, $joinedAt): string
    {
        $date = $joinedAt ? Carbon::parse($joinedAt)->format('d-m-Y') : '-';

        return trim((string) $name) . ' - mulai dari ' . $date;
    }

    protected function toSeconds(string $time): int
    {
        [$h, $m, $s] = array_pad(explode(':', $time), 3, 0);

        return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
    }
}