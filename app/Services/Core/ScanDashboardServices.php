<?php

namespace App\Services\Core;

use App\Support\AttendanceScanConfig;
use App\Models\Core\Attendance;
use App\Models\Core\AttendanceSchedule;
use App\Models\Core\Person;
use App\Models\Core\SpecialSchedule;
use App\Models\Std\Student;
use App\Models\Sys\AcademicCalendar;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data untuk halaman dashboard scan absensi (statistik, fase waktu, timeline, pengumuman).
 * Dipakai oleh halaman scan (render awal), endpoint polling, dan respons scan.
 */
class ScanDashboardServices
{
    protected const DAYS  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    protected const LIMIT = 15;

    public function build(): array
    {
        $now       = Carbon::now();
        $lembagaId = lembaga()?->id;
        $schedule  = $this->todaySchedule($lembagaId, $now);
        $total     = $this->studentPersons($lembagaId)->count();
        $rows      = $this->todayRows($lembagaId, $now);

        // Jadwal khusus (ujian) hari ini. Bila ada, statistik reguler hanya menghitung siswa di luar
        // rombel jadwal khusus, dan siswa rombel tersebut dihitung di statistik khusus (sp_*).
        $special   = $this->specialToday($lembagaId, $now);
        $spStats   = ['sp_total' => 0, 'sp_hadir' => 0, 'sp_belum' => 0, 'sp_keluar' => 0];
        $regRows   = $rows;
        $regTotal  = $total;
        $spTotal   = 0;

        if ($special) {
            $spTotal  = $this->specialStudentCount($lembagaId, $special['class_ids']);
            $spRows   = $rows->filter(fn ($r) => $r->special_schedule_slot_id !== null);
            $regRows  = $rows->filter(fn ($r) => $r->special_schedule_slot_id === null);
            $regTotal = max(0, $total - $spTotal);

            $spIn    = $spRows->filter(fn ($r) => $r->check_in !== null && $r->status === 'Hadir')->count();
            $spOut   = $spRows->filter(fn ($r) => $r->check_out !== null && $r->status === 'Hadir')->count();
            $spStats = [
                'sp_total'  => $spTotal,
                'sp_hadir'  => $spIn,
                'sp_belum'  => max(0, $spTotal - $spIn),
                'sp_keluar' => $spOut,
            ];
        }

        return [
            'server_time'   => $now->format('H:i:s'),
            'date'          => $now->translatedFormat('l, d F Y'),
            'stats'         => $this->stats($regRows, $schedule, $regTotal) + $spStats + $this->timelineCounts($rows),
            'phase'         => $this->phase($schedule, $now),
            'special'       => $special ? [
                'active' => true,
                'names'  => $special['schedules']->pluck('name')->all(),
                'rombel' => count($special['class_ids']),
                'siswa'  => $spTotal,
            ] : ['active' => false],
            'special_phase' => $this->specialPhase($special, $now),
            'timeline'      => $this->timeline($rows, $schedule),
            'announcements' => $this->announcements($now, $special),
        ];
    }

    // ------------------------------------------------------------------
    // Jadwal khusus (ujian)
    // ------------------------------------------------------------------

    /**
     * Jadwal khusus aktif hari ini beserta slot & rombelnya (null bila tidak ada).
     *
     * @return array{schedules: Collection, slots: array, class_ids: int[]}|null
     */
    protected function specialToday($lembagaId, Carbon $now): ?array
    {
        if (!$lembagaId) {
            return null;
        }

        $schedules = SpecialSchedule::withoutGlobalScope('school_institution')
            ->where('school_institution_id', $lembagaId)
            ->onDate($now)
            ->with(['slots.classes' => fn ($q) => $q->withoutGlobalScope('school_institution')])
            ->orderBy('start_date')
            ->get()
            ->filter(fn ($s) => $s->slots->isNotEmpty())
            ->values();

        if ($schedules->isEmpty()) {
            return null;
        }

        $slots = [];
        $ids   = [];
        foreach ($schedules as $schedule) {
            foreach ($schedule->slots as $slot) {
                $names   = $slot->classes->pluck('name')->sort_order()->values()->all();
                $slots[] = ['model' => $slot, 'schedule' => $schedule->name, 'names' => $names];
                $ids     = array_merge($ids, $slot->classes->pluck('id')->all());
            }
        }

        return ['schedules' => $schedules, 'slots' => $slots, 'class_ids' => array_values(array_unique($ids))];
    }

    /** Jumlah siswa aktif yang rombel terakhirnya ikut jadwal khusus. */
    protected function specialStudentCount($lembagaId, array $classIds): int
    {
        if (!$classIds) {
            return 0;
        }

        return $this->studentPersons($lembagaId)
            ->whereHasMorph('referenceable', [Student::class], function ($q) use ($classIds) {
                $q->whereHas('classRoomLatest', fn ($c) => $c->whereIn('class_id', $classIds));
            })
            ->count();
    }

    /**
     * Fase countdown jadwal khusus. Slot yang ditampilkan: yang sedang berjalan (paling awal mulai),
     * bila belum ada yang berjalan slot terdekat, bila semua selesai slot terakhir.
     * Format sama dengan phase() supaya dashboard bisa memakai ulang kartu countdown.
     */
    protected function specialPhase(?array $special, Carbon $now): ?array
    {
        if (!$special) {
            return null;
        }

        $nowSec = $now->secondsSinceMidnight();
        $pick   = null;

        foreach ($special['slots'] as $s) {
            $phase = $s['model']->phaseAt($now);
            $order = in_array($phase, ['checkin_early', 'checkin_urgent', 'checkout'], true) ? 0 : ($phase === 'before_open' ? 1 : 2);
            $start = $this->seconds($s['model']->start_time) ?? 0;

            $better = $pick === null
                || $order < $pick['order']
                || ($order === $pick['order'] && ($order === 2 ? $start > $pick['start'] : $start < $pick['start']));

            if ($better) {
                $pick = ['slot' => $s, 'phase' => $phase, 'order' => $order, 'start' => $start];
            }
        }

        $slot  = $pick['slot']['model'];
        $phase = $pick['phase'];
        $jam   = substr($slot->start_time, 0, 5) . '–' . substr($slot->end_time, 0, 5);
        $names = Str::limit(implode(', ', $pick['slot']['names']), 70);
        $info  = "Khusus {$jam} · {$names}.";

        [$label, $note, $mark, $tone, $target] = match ($phase) {
            'before_open'    => ['Check In Khusus Belum Dibuka', "$info Mohon tunggu hingga Check In dibuka.", 'BELUM', 'idle', $slot->min_check_in],
            'checkin_early'  => ['Check In Jadwal Khusus', "$info Check In tepat waktu hingga jam mulai.", 'MASUK', 'ok', $slot->start_time],
            'checkin_urgent' => ['Terlambat, Segera Check In', "$info Check In dicatat terlambat hingga jam selesai.", 'TERLAMBAT', 'closed', $slot->end_time],
            'checkout'       => ['Segera Lakukan Check Out', "$info Check Out dibuka hingga " . substr($slot->max_check_out, 0, 5) . '.', 'KELUAR', 'ok', $slot->max_check_out],
            default          => ['Jadwal Khusus Selesai', 'Seluruh Rombel di jadwal khusus hari ini telah berakhir.', 'SELESAI', 'idle', null],
        };

        $targetSec = $target === null ? null : $this->seconds($target);
        $left      = $targetSec === null ? null : max(0, $targetSec - $nowSec);

        return $this->phaseInfo("sp{$slot->id}:{$phase}", $label, $note, $mark, $tone, $targetSec, $left);
    }

    // ------------------------------------------------------------------
    // Sumber data
    // ------------------------------------------------------------------

    /** Jadwal absensi (tipe ATTN) untuk hari ini. Sama dengan yang dipakai AttendanceServices::processScan. */
    protected function todaySchedule($lembagaId, Carbon $now): ?AttendanceSchedule
    {
        return AttendanceSchedule::query()
            ->when($lembagaId, fn ($q) => $q->where('school_institution_id', $lembagaId))
            ->whereHas('scheduleType', fn ($q) => $q->where('code', 'ATTN'))
            ->where('day_of_week', self::DAYS[$now->dayOfWeek])
            ->first();
    }

    /** Person milik siswa aktif (kode kartu RFID ada di kolom `code`). */
    protected function studentPersons($lembagaId)
    {
        return Person::query()
            ->where('referenceable_type', Student::class)
            ->where('status', 'active')
            ->when($lembagaId, fn ($q) => $q->where('school_institution_id', $lembagaId));
    }

    /** Baris absensi siswa hari ini (kolom ringan saja; relasi dimuat hanya untuk item timeline). */
    protected function todayRows($lembagaId, Carbon $now): Collection
    {
        return Attendance::query()
            ->when($lembagaId, fn ($q) => $q->where('school_institution_id', $lembagaId))
            ->whereDate('date', $now->toDateString())
            ->whereIn('person_id', $this->studentPersons($lembagaId)->select('id'))
            ->with(['studentSnapshot', 'classroomSnapshot', 'semesterSnapshot', 'academicYearSnapshot', 'scheduleSnapshot'])
            ->get(['id', 'person_id', 'check_in', 'check_out', 'status', 'status_in', 'status_out', 'late_duration', 'early_leave_duration', 'note', 'method', 'updated_at', 'attendance_student_snapshot_id', 'attendance_classroom_snapshot_id', 'attendance_semester_snapshot_id', 'attendance_academic_year_snapshot_id', 'attendance_schedule_snapshot_id', 'special_schedule_slot_id']);
    }

    // ------------------------------------------------------------------
    // Statistik
    // ------------------------------------------------------------------

    protected function stats(Collection $rows, ?AttendanceSchedule $schedule, int $total): array
    {
        // status = keberadaan (Hadir/Izin/Sakit/Alpa); hanya Hadir yang punya check_in.
        $in  = $rows->filter(fn ($r) => $r->check_in !== null && $r->status === 'Hadir');
        $out = $rows->filter(fn ($r) => $r->check_out !== null && $r->status === 'Hadir');
        $bebas = $rows->filter(fn ($r) => $r->status !== null && $r->status === 'Bebas');

        // status_in: On time / Toleransi / Lambat (status sendiri selalu Hadir).
        $late      = $in->filter(fn ($r) => in_array($this->inStatus($r), ['Toleransi', 'Lambat'], true));
        $tolerance = $late->filter(fn ($r) => $this->inStatus($r) === 'Toleransi');

        $alpa  = $rows->filter(fn ($r) => $this->statusIs($r, 'alpa'))->count();
        $izin  = $rows->filter(fn ($r) => $this->statusIs($r, 'izin'))->count();
        $sakit = $rows->filter(fn ($r) => $this->statusIs($r, 'sakit'))->count();

        return [
            'total'        => $total,
            'alpa'         => $alpa,
            'izin'         => $izin,
            'sakit'        => $sakit,
            'hadir'        => $in->count(),
            'bebas'        => $bebas->count(),
            'keluar'       => $out->count(),
            // Belum hadir = belum punya catatan apa pun hari ini (bukan hadir/izin/sakit/alpa/bebas).
            'belum_hadir'  => max(0, $total - $in->count() - $izin - $sakit - $alpa - $bebas->count()),
            // Belum keluar = sudah hadir tetapi belum check out.
            'belum_keluar' => max(0, $in->count() - $out->count()),
            'tepat_in'     => $in->filter(fn ($r) => $this->inStatus($r) === 'On time')->count(),
            'tepat_out'    => $out->filter(fn ($r) => $this->outStatus($r) === 'On time')->count(),
            'toleransi'    => $tolerance->count(),
            // Terlambat = semua check in yang tidak tepat waktu (Toleransi + Lambat).
            'terlambat'    => $late->count(),
            'lebih_awal'   => $out->filter(fn ($r) => $this->outStatus($r) === 'Lebih Awal')->count(),
        ];
    }

    /** Status kehadiran (kolom status) sama dengan $name, tanpa membedakan huruf besar/kecil. */
    protected function statusIs($row, string $name): bool
    {
        return strtolower(trim((string) $row->status)) === $name;
    }

    /**
     * Angka pada judul card timeline. Dihitung dari semua baris hari ini (termasuk rombel jadwal khusus)
     * supaya sama dengan isi daftarnya, terpisah dari statistik reguler.
     */
    protected function timelineCounts(Collection $rows): array
    {
        $in = $rows->filter(fn ($r) => $r->check_in !== null && $r->status === 'Hadir');

        return [
            'tl_alpa'      => $rows->filter(fn ($r) => $this->statusIs($r, 'alpa'))->count(),
            'tl_izin'      => $rows->filter(fn ($r) => $this->statusIs($r, 'izin'))->count(),
            'tl_sakit'     => $rows->filter(fn ($r) => $this->statusIs($r, 'sakit'))->count(),
            'tl_tepat'     => $in->filter(fn ($r) => $this->inStatus($r) === 'On time')->count(),
            'tl_terlambat' => $in->filter(fn ($r) => in_array($this->inStatus($r), ['Toleransi', 'Lambat'], true))->count(),
        ];
    }

    /**
     * Baris Lambat dibagi dua (batas inklusif di lateTolerance):
     *  Toleransi : check_in <= lateTolerance
     *  Terlambat : check_in >  lateTolerance
     */
    protected function isTolerance($row, ?AttendanceSchedule $schedule = null): bool
    {
        return $this->inStatus($row) === 'Toleransi';
    }

    /**
     * Status masuk sebuah baris: 'On time' | 'Toleransi' | 'Lambat' (null bila belum check in).
     * Bersumber dari kolom status_in.
     */
    protected function inStatus($row): ?string
    {
        if ($row->check_in === null) {
            return null;
        }

        return match (strtolower(trim((string) $row->status_in))) {
            'toleransi' => 'Toleransi',
            'lambat'    => 'Lambat',
            default     => 'On time',
        };
    }

    /** Status keluar sebuah baris: 'On time' | 'Lebih Awal' (null bila belum check out). Bersumber dari status_out. */
    protected function outStatus($row): ?string
    {
        if ($row->check_out === null) {
            return null;
        }

        return strtolower(trim((string) $row->status_out)) === 'lebih awal' ? 'Lebih Awal' : 'On time';
    }

    /**
     * late_tolerance = tolerance_time, berupa BATAS WAKTU (jam), mis. 07:15:00.
     * Kosong dianggap sama dengan start_time (tanpa masa toleransi). Dijaga di antara start_time dan max_check_in.
     */
    protected function lateToleranceSeconds(AttendanceSchedule $schedule): ?int
    {
        $start = $this->seconds($schedule->start_time);
        $sec   = $this->seconds($schedule->tolerance_time) ?? $start;

        if ($sec === null) {
            return null;
        }

        if ($start !== null) {
            $sec = max($sec, $start);
        }

        $max = $this->seconds($schedule->max_check_in);

        return $max !== null ? min($sec, $max) : $sec;
    }

    // ------------------------------------------------------------------
    // Fase waktu (kartu hitung mundur)
    // ------------------------------------------------------------------

    /**
     * Alur fase (urut waktu), mengikuti komponen React WorkPatternCountdown.
     * lateTolerance = tolerance_time (batas waktu / jam, mis. 07:15).
     *  before_open       now <  min_check_in                              ditolak
     *  checkin_early     min_check_in <= now <  start_time                Hadir (tepat waktu)
     *  checkin_tolerance start_time   <= now <= lateTolerance             Lambat (toleransi)
     *  checkin_urgent    lateTolerance <  now <= max_check_in             Lambat (terlambat)
     *  checkin_closed    max_check_in  <  now <  min_check_out            ditolak
     *  checkout_early    min_check_out <= now <  end_time                 check out lebih awal
     *  checkout          end_time      <= now <= max_check_out            check out tepat waktu
     *  done              now > max_check_out                              ditolak
     *
     * Hitung mundur selalu menuju batas fase berikutnya. Kolom jadwal yang kosong dilewati.
     */
    public function phase(?AttendanceSchedule $schedule, Carbon $now): array
    {
        if (!$schedule || !$schedule->is_active) {
            return $this->phaseInfo('holiday', 'Hari Libur', 'Absensi tidak aktif hari ini.', 'LIBUR', 'idle');
        }

        // [batas (detik), key, judul, catatan, watermark, tone, geser]
        // geser = 1: fase sebelumnya inklusif di batas ini (<=), jadi fase ini mulai 1 detik sesudahnya.
        $steps = [
            [$this->seconds($schedule->min_check_in) ?? 0, 'checkin_early', 'Silakan Lakukan Check In', 'Check In tepat waktu.', 'MASUK', 'ok', 0],
            [$this->seconds($schedule->start_time), 'checkin_tolerance', 'Toleransi Keterlambatan', 'Check In dicatat toleransi.', 'MASUK', 'warn', 0],
            [$this->lateToleranceSeconds($schedule), 'checkin_urgent', 'Terlambat, Segera Lakukan Check In', 'Check In dicatat terlambat.', 'TERLAMBAT', 'closed', 1],
            [$this->seconds($schedule->max_check_in), 'checkin_closed', 'Check In Ditutup',
                AttendanceScanConfig::allowAfterCheckInClosed()
                    ? 'Check In tetap diizinkan, dicatat ' . AttendanceScanConfig::statusAfterCheckInClosed() . '.'
                    : 'Check In & Check Out tidak diizinkan.', 'TUTUP', 'idle', 1],
            [$this->seconds($schedule->min_check_out), 'checkout_early', 'Check Out Lebih Awal', 'Check Out dicatat lebih awal.', 'KELUAR', 'warn', 0],
            [$this->seconds($schedule->end_time), 'checkout', 'Segera Lakukan Check Out', 'Check Out tepat waktu.', 'KELUAR', 'ok', 0],
            [$this->seconds($schedule->max_check_out), 'done', 'Presensi Telah Ditutup',
                AttendanceScanConfig::allowAfterCheckOutClosed()
                    ? 'Presensi ditutup, scan tetap diizinkan.'
                    : 'Presensi hari ini telah berakhir. Silahkan datang kembali di hari berikutnya.', 'SELESAI', 'idle', 1],
        ];

        $bounds = [];
        foreach ($steps as [$sec, $key, $label, $note, $mark, $tone, $shift]) {
            if ($sec !== null) {   // kolom jadwal yang kosong dilewati
                $bounds[] = ['sec' => $sec + $shift, 'shift' => $shift] + compact('key', 'label', 'note', 'mark', 'tone');
            }
        }
        usort_order($bounds, fn ($a, $b) => $a['sec'] <=> $b['sec']);

        $nowSec  = $now->secondsSinceMidnight();
        $current = null;
        $next    = $bounds[0] ?? null;

        foreach ($bounds as $i => $b) {
            if ($b['sec'] <= $nowSec) {
                $current = $b;
                $next    = $bounds[$i + 1] ?? null;
            }
        }

        // jam batas yang ditampilkan (batas inklusif, sama seperti target di React)
        $targetSec = $next === null ? null : $next['sec'] - $next['shift'];
        $left      = $targetSec === null ? null : max(0, $targetSec - $nowSec);

        if ($current === null) {
            return $this->phaseInfo(
                'before_open',
                'Presensi Belum Dibuka',
                'Mohon tunggu hingga waktu Check In dibuka.',
                'BELUM',
                'idle',
                $targetSec,
                $left
            );
        }

        return $this->phaseInfo($current['key'], $current['label'], $current['note'], $current['mark'], $current['tone'], $targetSec, $left);
    }

    protected function phaseInfo(string $key, string $label, string $note, string $mark, string $tone = 'ok', ?int $targetSec = null, ?int $left = null): array
    {
        return [
            'key'          => $key,
            'label'        => $label,
            'note'         => $note,
            'mark'         => $mark,
            'tone'         => $tone,
            'target'       => $targetSec === null ? null : gmdate('H:i:s', $targetSec),
            'seconds_left' => $left,
        ];
    }

    // ------------------------------------------------------------------
    // Timeline
    // ------------------------------------------------------------------

    protected function timeline(Collection $rows, ?AttendanceSchedule $schedule): array
    {
        $in = $rows->filter(fn ($r) => $r->check_in !== null && $r->status === 'Hadir');

        $latest = fn (Collection $c) => $c->sort_orderByDesc('updated_at')->take(self::LIMIT)->values();

        $alpa  = $latest($rows->filter(fn ($r) => $this->statusIs($r, 'alpa')));
        $izin  = $latest($rows->filter(fn ($r) => $this->statusIs($r, 'izin') || $this->statusIs($r, 'sakit')));
        $tepat = $latest($in->filter(fn ($r) => $this->inStatus($r) === 'On time'));
        $late  = $latest($in->filter(fn ($r) => in_array($this->inStatus($r), ['Toleransi', 'Lambat'], true)));

        $people = $this->peopleFor($alpa->merge($izin)->merge($tepat)->merge($late));

        return [
            'alpa'      => $alpa->map(fn ($r) => $this->itemStatus($r))->all(),
            'izin'      => $izin->map(fn ($r) => $this->itemStatus($r))->all(),
            'tepat'     => $tepat->map(fn ($r) => $this->item($r, $people, 'tepat', $schedule))->all(),
            'terlambat' => $late->map(fn ($r) => $this->item($r, $people, 'terlambat', $schedule))->all(),
        ];
    }

    /** Item timeline untuk baris tanpa check in (Alpa / Izin / Sakit). */
    protected function itemStatus($row): array
    {
        $student  = $row->studentSnapshot;
        $class    = $row->classroomSnapshot;
        $semester = $row->semesterSnapshot;
        $academic = $row->academicYearSnapshot;
        $status   = ucfirst(strtolower(trim((string) $row->status)));

        $time     = $row->updated_at ? Carbon::parse($row->updated_at)->format('H:i:s') : null;
        if ($status == 'Alpa' || $status == 'Sakit' || $status == 'Izin') {
            $time = $row->note ?? $row->method;
        }
        return [
            'id'     => $row->id,
            'type'   => 'status',
            'name'   => $student?->name ?? $row->person?->referenceable?->name ?? '-',
            'class'  => collect([$class?->name, $semester?->name, $academic?->name])->filter()->implode(' · ') ?: '-',
            'avatar' => $this->avatarUrl($student?->avatar),
            'status' => $status,
            'time'   => $time,
            'tone'   => $status === 'Alpa' ? 'late' : 'warn',
        ];
    }

    /** Muat Person + siswa + kelas sekali untuk semua item timeline. */
    protected function peopleFor(Collection $rows): Collection
    {
        return $rows;
        Log::info($rows);
        $ids = $rows->pluck('person_id')->unique()->values();

        return Person::query()
            ->whereIn('id', $ids)
            ->with('referenceable.class')
            ->get()
            ->keyBy('id');
    }

    protected function item($row, Collection $people, string $list, ?AttendanceSchedule $schedule): array
    {
        $student    = $row->studentSnapshot;
        $class      = $row->classroomSnapshot;
        $semester   = $row->semesterSnapshot;
        $academic   = $row->academicYearSnapshot;
        $isOut      = $list === 'terbaru' && $row->check_out !== null;
        $when       = $isOut ? $row->check_out : $row->check_in;

        if ($isOut) {
            $early = $this->outStatus($row) === 'Lebih Awal';
            $label = $early ? 'Pulang awal ' . $row->early_leave_duration : 'Check out';
            $tone  = $early ? 'warn' : 'ok';
        } elseif (in_array($this->inStatus($row), ['Toleransi', 'Lambat'], true)) {
            $tol   = $this->isTolerance($row, $schedule);
            $label = ($tol ? 'Toleransi +' : 'Terlambat +') . ($row->late_duration ?: '00:00:00');
            $tone  = $tol ? 'warn' : 'late';
        } else {
            $label = 'Tepat waktu';
            $tone  = 'ok';
        }

        $labelIn = 'On Time';
        $labelOut = 'On Time';
        if (in_array($this->inStatus($row), ['Toleransi', 'Lambat'], true)) {
            $labelIn = '+'.$row->late_duration;
        }
        if ($this->outStatus($row) === 'Lebih Awal') {
            $labelOut = '-'.$row->early_leave_duration;
        }

        return [
            'id'                => $row->id,
            'name'              => $student?->name ?? '-',
            'class'             => collect([$class?->name, $semester?->name, $academic?->name])->filter()->implode(' · ') ?: '-',
            'avatar'            => $this->avatarUrl($student?->avatar),
            'type'              => $isOut ? 'out' : 'in',
            'time_in'           => $row->check_in ? Carbon::parse($row->check_in)->format('H:i:s') : null,
            'time_out'          => $row->check_out ? Carbon::parse($row->check_out)->format('H:i:s') : null,
            'status_in'         => $row->status_in,
            'status_out'        => $row->status_out,
            'label_in'          => $labelIn,
            'label_out'         => $row->check_out ? $labelOut : null,
            'time'              => Carbon::parse($when)->format('H:i:s'),
            'label'             => $label,
            'tone'              => $tone,
        ];
    }

    protected function avatarUrl(?string $path): ?string
    {
        return $path ? Storage::url($path) : null;
    }

    // ------------------------------------------------------------------
    // Pengumuman (kalender akademik)
    // ------------------------------------------------------------------

    protected function announcements(Carbon $now, ?array $special = null): array
    {
        $today = $now->copy()->startOfDay();

        // Jadwal khusus hari ini + daftar rombelnya selalu tampil paling depan.
        $specialItems = [];
        foreach ($special['schedules'] ?? [] as $schedule) {
            $lines = $schedule->slots->map(function ($slot) {
                // $names = $slot->classes->pluck('name')->sort_order()->implode(', ');
                $badges = $slot->classes->sort_orderBy('name')->map(function ($class) {
                    return '<span class="px-1 py-0 rounded text-xs font-medium bg-success text-white">' . e($class->name) . '</span>';
                })->implode(' ');

                return 'Jam <b>'.substr($slot->start_time, 0, 5) . '</b> s/d <b>' . substr($slot->end_time, 0, 5) . "</b> " . $badges;
            })->all();

            $specialItems[] = [
                'id'          => 'special-' . $schedule->id,
                'title'       => $schedule->name,
                'description' => ucwords(strtolower($schedule->description))." \n ".implode("\n", $lines),
                'range'       => $now->translatedFormat('d F Y'),
                'badge'       => 'JADWAL KHUSUS',
                'exempt'      => false,
            ];
        }

        $calendar = AcademicCalendar::query()
            ->whereDate('end_date', '>=', $today->toDateString())
            ->whereDate('start_date', '<=', $today->copy()->addDays(30)->toDateString())
            ->orderBy('start_date')
            ->limit(10)
            ->get()
            ->map(function ($c) use ($today) {
                $start   = Carbon::parse($c->start_date);
                $end     = Carbon::parse($c->end_date);
                $ongoing = $start->lte($today);

                return [
                    'id'          => $c->id,
                    'title'       => $c->name,
                    'description' => $c->description,
                    'range'       => $start->isSameDay($end)
                        ? $start->translatedFormat('d F Y')
                        : $start->translatedFormat('d F Y') . ' - ' . $end->translatedFormat('d F Y'),
                    'badge'       => $ongoing ? 'BERLANGSUNG' : 'AKAN DATANG',
                    'exempt'      => (bool) $c->is_attendance_exempt,
                ];
            })
            ->values()
            ->all();

        return array_merge($specialItems, $calendar);
    }

    // ------------------------------------------------------------------

    /** 'HH:MM[:SS]' → detik sejak tengah malam; null bila kosong/tidak valid. */
    protected function seconds($time): ?int
    {
        if (blank($time)) {
            return null;
        }

        try {
            return Carbon::parse($time)->secondsSinceMidnight();
        } catch (\Throwable) {
            return null;
        }
    }
}