<?php
namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Absensi;
use App\Models\Core\Attendance;
use App\Models\Core\AttendanceSchedule;
use App\Models\Core\AttendanceAcademicYearSnapshot;
use App\Models\Core\AttendanceClassroomSnapshot;
use App\Models\Core\AttendanceScheduleSnapshot;
use App\Models\Core\AttendanceSemesterSnapshot;
use App\Models\Core\SpecialSchedule;
use App\Models\Core\SpecialScheduleSlot;
use App\Models\Core\AttendanceStudentSnapshot;
use App\Models\Core\Person;
use App\Models\Kelas;
use App\Models\LembagaSekolah;
use App\Models\Siswa;
use App\Models\Std\Student;
use App\Models\Sys\SchoolInstitution;
use App\Services\Edu\AttendancePointServices;
use App\Support\AttendanceScanConfig;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AttendanceServices
{
    use ResponderHelper;

    protected $modelAbsensi;
    protected $modelSiswa;
    protected $modelLembaga;
    protected $attendanceSchedule;
    protected $modelPerson;

    /** Memo per instance (job harian memproses banyak siswa): snapshot yang sudah dicari/dibuat. */
    protected array $snapshotIds = [];
    protected array $activeAcademic = [];

     /**
     * Create a new service instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->modelAbsensi = new Attendance();
        $this->modelSiswa = new Student();
        $this->modelPerson = new Person();
        $this->modelLembaga = new SchoolInstitution();
        $this->attendanceSchedule = new AttendanceSchedule();
    }

    function index() 
    {
        $data = $this->modelAbsensi->orderBy('id', 'asc');
        if (request()->column && request()->value) {
            $data->where(request()->column, request()->value);
        }
        return $data->get();
    }

    function getLimit()
    {
        return $this->modelAbsensi->orderBy('id', 'desc')->whereDate('check_in', date('Y-m-d'))->get();    
    }

    function snapshot($request)
    {
        return $this->modelLembaga->find(lembaga()->id)->update([
            'snapshot' => $request->snapshot == 'true' ? true : false
        ]);
    }

    public function storeJob(): void
    {
        $students = $this->modelPerson
            ->where('referenceable_type', Student::class)
            ->where('status', 'active')
            ->get();

        Log::info('===== Generate Attendance Job Started =====', [
            'total_students' => $students->count(),
            'started_at' => now()->toDateTimeString(),
        ]);

        foreach ($students as $index => $student) {

            $data = [
                'rfid'      => $student->code,
                'snapshot'  => null,
                'scan'      => 'job',
            ];

            try {

                $result = $this->storeScan($data);

                Log::info('Attendance processed', [
                    'no'        => $index + 1,
                    'person_id' => $student->id,
                    'status'    => $result['status'],
                    'rfid'      => $student->code,
                    'result'    => $result,
                ]);

            } catch (\Throwable $e) {

                Log::error('Attendance failed', [
                    'no'        => $index + 1,
                    'person_id' => $student->id,
                    'rfid'      => $student->code,
                    'message'   => $e->getMessage(),
                ]);

            }
        }

        Log::info('===== Generate Attendance Job Finished =====', [
            'finished_at' => now()->toDateTimeString(),
        ]);
    }
    /**
     * Hubungkan absensi ke snapshot per jenis data (siswa, kelas, semester, tahun ajaran, jadwal)
     * lewat kolom attendance_*_snapshot_id di core_attendances.
     *
     * - Snapshot dipakai bersama oleh banyak absensi selama datanya sama; baris baru dibuat hanya
     *   bila datanya berubah (dibandingkan lewat snapshot_hash).
     * - Hanya kolom yang masih kosong yang diisi, jadi data pada saat absensi pertama dibuat tidak
     *   bergeser oleh scan berikutnya (mis. check out).
     * - Tidak melempar error agar scan tetap berhasil; kegagalan dicatat di storage/logs.
     */
    protected function saveAttendanceSnapshots($attendance, $siswa, $schedule): void
    {
        $resolvers = [
            'attendance_student_snapshot_id'       => fn () => $this->studentSnapshotId($siswa),
            'attendance_classroom_snapshot_id'     => fn () => $this->classroomSnapshotId($siswa),
            'attendance_semester_snapshot_id'      => fn () => $this->semesterSnapshotId(),
            'attendance_academic_year_snapshot_id' => fn () => $this->academicYearSnapshotId(),
            'attendance_schedule_snapshot_id'      => fn () => $this->scheduleSnapshotId($schedule),
        ];

        $update = [];
        foreach ($resolvers as $column => $resolve) {
            if ($attendance->{$column}) {
                continue;
            }
            try {
                $id = $resolve();
                if ($id) {
                    $update[$column] = $id;
                }
            } catch (\Throwable $e) {
                Log::error('Snapshot absensi gagal: ' . $column, [
                    'attendance_id' => $attendance->id ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($update) {
            try {
                $attendance->forceFill($update)->save();
            } catch (\Throwable $e) {
                Log::error('Simpan relasi snapshot ke core_attendances gagal', [
                    'attendance_id' => $attendance->id ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Isi snapshot untuk absensi yang sudah ada (mis. absensi lama sebelum fitur snapshot).
     * Memakai data siswa/kelas/semester/tahun ajaran/jadwal SAAT INI sebagai pendekatan.
     */
    public function fillSnapshots($attendance): void
    {
        $siswa = $attendance->person?->referenceable;
        if (!$siswa instanceof Student) {
            return;
        }

        $this->saveAttendanceSnapshots($attendance, $siswa, $attendance->schedule);
    }

    protected function studentSnapshotId($siswa): ?int
    {
        return $this->snapshotId(AttendanceStudentSnapshot::class, 'student_id', $siswa->id, [
            'code'   => $siswa->code->code ?? null,
            'name'   => $siswa->name,
            'nisn'   => $siswa->nisn,
            'nipd'   => $siswa->nipd,
            'gender' => $siswa->gender,
            'avatar' => $siswa->avatar,
            'status' => $siswa->status,
        ]);
    }

    protected function classroomSnapshotId($siswa): ?int
    {
        // Kelas siswa = kelas dari classroom terakhir (std_student_classrooms lewat classRoomLatest).
        // Snapshot kelas disimpan berdasarkan class_id + hash (kode & nama kelas saat absen).
        $class = $siswa->current_class;

        if (!$class) {
            Log::warning('Snapshot kelas absensi dilewati: siswa belum punya kelas (classRoomLatest kosong).', [
                'student_id' => $siswa->id ?? null,
            ]);

            return null;
        }

        return $this->snapshotId(AttendanceClassroomSnapshot::class, 'class_id', $class->id, [
            'code' => $class->code,
            'name' => $class->name,
        ]);
    }

    protected function semesterSnapshotId(): ?int
    {
        $semester = $this->activeAcademic['semester'] ??= (\App\Models\Sys\Semester::where('status', 'Active')->first() ?: false);

        return $semester ? $this->snapshotId(AttendanceSemesterSnapshot::class, 'semester_id', $semester->id, [
            'code' => $semester->code,
            'name' => $semester->name,
        ]) : null;
    }

    protected function academicYearSnapshotId(): ?int
    {
        $year = $this->activeAcademic['year'] ??= (\App\Models\Sys\AcademicYear::where('status', 'Active')->first() ?: false);

        return $year ? $this->snapshotId(AttendanceAcademicYearSnapshot::class, 'academic_year_id', $year->id, [
            'code' => $year->code,
            'name' => $year->name,
        ]) : null;
    }

    protected function scheduleSnapshotId($schedule): ?int
    {
        return $schedule ? $this->snapshotId(AttendanceScheduleSnapshot::class, 'schedule_id', $schedule->id, [
            'schedule_type_id' => $schedule->schedule_type_id,
            'day_of_week'      => $schedule->day_of_week,
            'start_time'       => $schedule->start_time,
            'end_time'         => $schedule->end_time,
            'tolerance_time'   => $schedule->tolerance_time,
            'min_check_in'     => $schedule->min_check_in,
            'max_check_in'     => $schedule->max_check_in,
            'min_check_out'    => $schedule->min_check_out,
            'max_check_out'    => $schedule->max_check_out,
            'is_active'        => (bool) $schedule->is_active,
        ]) : null;
    }

    /**
     * Ambil snapshot dengan data yang sama (sumber + hash), atau buat baru bila belum ada.
     * Tidak ada penulisan bila datanya tidak berubah.
     */
    protected function snapshotId(string $model, string $sourceColumn, $sourceId, array $attributes): ?int
    {
        if ($sourceId === null) {
            return null;
        }

        $hash = hash('sha256', json_encode($attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $memo = $model . '|' . $sourceId . '|' . $hash;

        if (isset($this->snapshotIds[$memo])) {
            return $this->snapshotIds[$memo];
        }

        $keys = [$sourceColumn => $sourceId, 'snapshot_hash' => $hash];

        $row = $model::where($keys)->first();

        if (!$row) {
            // INSERT ... ON CONFLICT DO NOTHING: aman bila dua proses membuat snapshot yang sama bersamaan,
            // dan tidak membatalkan transaksi PostgreSQL yang sedang berjalan (berbeda dengan menangkap exception).
            $now = now();
            $model::query()->insertOrIgnore([array_merge(
                $keys,
                ['created_by' => auth()->id()],
                $attributes,
                ['created_at' => $now, 'updated_at' => $now]
            )]);

            $row = $model::where($keys)->first();

            if (!$row) {
                throw new \RuntimeException('Snapshot absensi gagal dibuat.');
            }
        }

        return $this->snapshotIds[$memo] = (int) $row->id;
    }

    function storeScan($request)
    {
        try {
            // First, process the scan to validate and get business logic
            $processScanResult = $this->processScan($request);
            if (!$processScanResult['status']) {
                // Validation failed
                return $processScanResult;
            }

            $data = $processScanResult['data'];
            $inOrOut = $data['in_or_out'];

            // Get student and schedule
            $siswa = $this->modelSiswa->with('classRoomLatest.class')->whereHas('code', function ($query) use ($request) {
                $query->where('code', $request['rfid']);
            })->first();

            $day_of_week = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $today = Carbon::now()->dayOfWeek;
            $schedule = $this->attendanceSchedule->where('school_institution_id', lembaga()->id)
                ->whereHas('scheduleType', function ($query) {
                    $query->where('code', 'ATTN');
                })
                ->where('day_of_week', $day_of_week[$today])
                ->first();

            // Jadwal khusus (ujian): slot dipilih processScan. core_attendances.schedule_id tetap diisi
            // jadwal reguler hari itu (kolom wajib); jam yang dipakai tercatat lewat special_schedule_slot_id
            // dan snapshot jadwal (jam slot).
            $slot = !empty($data['special_slot_id']) ? SpecialScheduleSlot::find($data['special_slot_id']) : null;
            if ($slot && !$schedule) {
                $schedule = $this->fallbackSchedule();
            }
            $snapshotSchedule = ($slot && $schedule) ? $slot->asSnapshotSchedule($schedule) : $schedule;

            if (!empty($data['auto_in_out'])) {
                // Check in + check out sekaligus untuk siswa yang belum check in.
                $payload = [
                    'school_institution_id' => lembaga()->id,
                    'schedule_id' => $schedule->id,
                    'person_id' => $siswa->code->id,
                    'date' => date('Y-m-d'),
                    'check_in' => $data['timestamp'],
                    'check_out' => $data['timestamp'],
                    'status' => $data['status_attendance'],
                    'status_in' => $data['status_in'],
                    'status_out' => $data['status_out'],
                    'late_duration' => $data['late_duration_time'],
                    'early_leave_duration' => $data['early_leave_duration_time'],
                    'method' => 'RFID',
                    'special_schedule_slot_id' => $slot?->id,
                ];
                $existing = $this->modelAbsensi
                    ->where('person_id', $siswa->code->id)
                    ->whereDate('date', date('Y-m-d'))
                    ->first();
                $payload = $this->applyClosedScan($payload, $existing, $data);
                if ($existing) {
                    $existing->update($payload);
                    $attendanceRecord = $existing;
                } else {
                    $attendanceRecord = $this->modelAbsensi->create($payload);
                }
            } elseif ($inOrOut == 'in') {
                // Create new attendance record
                $payload = [
                    'school_institution_id' => lembaga()->id,
                    'schedule_id' => $schedule->id,
                    'person_id' => $siswa->code->id,
                    'date' => date('Y-m-d'),
                    'check_in' => ($request['scan'] == 'job') ? null : $data['timestamp'],
                    'status' => $data['status_attendance'],
                    // Job harian (Alpa) tidak melakukan scan masuk, jadi status_in dibiarkan kosong.
                    'status_in' => ($request['scan'] == 'job') ? null : $data['status_in'],
                    'late_duration' => $data['late_duration_time'],
                    'method' => $request['scan'] == 'job' ? 'JOBS' :'RFID',
                    'special_schedule_slot_id' => $slot?->id,
                ];
                // Bila baris hari ini sudah ada tanpa check_in (Alpa/Izin/Sakit), perbarui — jangan buat ganda.
                $existing = $this->modelAbsensi
                    ->where('person_id', $siswa->code->id)
                    ->whereDate('date', date('Y-m-d'))
                    ->first();
                $payload = $this->applyClosedScan($payload, $existing, $data);
                if ($existing) {
                    $existing->update($payload);
                    $attendanceRecord = $existing;
                } else {
                    $attendanceRecord = $this->modelAbsensi->create($payload);
                }
            } else {
                if ($request['scan'] != 'job') {
                    // Update existing attendance record with check-out
                    $attendanceRecord = $this->modelAbsensi
                        ->where('person_id', $siswa->code->id)
                        ->whereDate('date', date('Y-m-d'))
                        ->first();
    
                    if (!$attendanceRecord) {
                        return [
                            'status' => false,
                            'message' => 'Absensi masuk tidak ditemukan.',
                            'data' => ['rfid' => $request['rfid']]
                        ];
                    }
    
                    $attendanceRecord->update([
                        'check_out' => $data['timestamp'],
                        'status_out' => $data['status_out'],
                        'early_leave_duration' => $data['early_leave_duration_time'],
                    ]);
                }
            }

            // Foto kamera (bila ada) tetap disimpan sebagai file.
            if ($request['snapshot']) {
                $image = str_replace('data:image/png;base64,', '', $request['snapshot']);
                $image = str_replace(' ', '+', $image);
                $imageName = 'snapshot_' . time() . '.png';
                $path = 'dokumen/snapshot/' . date('Y-m-d') . '/' . $imageName;
                Storage::disk('public')->put($path, base64_decode($image));
            }

            // Snapshot siswa, kelas, semester, tahun ajaran, jadwal -> core_attendance_*_snapshots
            $this->saveAttendanceSnapshots($attendanceRecord, $siswa, $snapshotSchedule);

            // Poin absensi (pelanggaran / prestasi) -> edu_student_point_transactions + edu_student_points.
            // Scan tetap berhasil bila poin gagal; kegagalan dicatat (perbaiki lewat: php artisan attendance:sync-points).
            try {
                (new AttendancePointServices())->sync($attendanceRecord);
            } catch (\Throwable $e) {
                Log::error('Poin absensi gagal disimpan', [
                    'attendance_id' => $attendanceRecord->id ?? null,
                    'message'       => $e->getMessage(),
                ]);
            }

            // Return success with frontend display data
            return [
                'status' => true,
                'message' => $processScanResult['message'],
                'type' => 'success_scan',
                'data' => $data
            ];

        } catch (\Throwable $th) {
            return [
                'status' => false,
                'type' => 'error_system',
                'message' => 'Sistem gangguan: ' . $th->getMessage(),
                'data' => ['rfid' => $request['rfid'] ?? 'N/A']
            ];
        }
    }


    /**
     * Sesuaikan payload absensi untuk baris yang sudah ada / baru.
     *
     * - Baris yang sudah ada mempertahankan status-nya (Izin / Sakit / Bebas), KECUALI Alpa otomatis dari
     *   job pada scan setelah ditutup: status diganti sesuai config (mis. tetap Alpa atau jadi Hadir).
     * - Scan setelah ditutup menambahkan catatan config (bila baris belum punya catatan).
     */
    protected function applyClosedScan(array $payload, $existing, array $data): array
    {
        $closed = !empty($data['closed_scan']);
        $note   = $closed ? ($data['closed_note'] ?? null) : null;

        if ($existing) {
            $replaceStatus = $closed && in_array(strtolower(trim((string) $existing->status)), ['', 'alpa'], true);
            if (!$replaceStatus) {
                unset($payload['status']);
            }
            if ($note && blank($existing->note)) {
                $payload['note'] = $note;
            }
        } elseif ($note) {
            $payload['note'] = $note;
        }

        return $payload;
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            $check = checkTerlambat($request->jam_masuk);
            // Payload insert
            $payload = $this->modelAbsensi->rawPayloadInsert($request);
            if ($request->hasFile('dokumen')) {
                $files = $request->file('dokumen');
                $path = $files->store('dokumen/'.strtolower($request->status_kehadiran).'/'.date('Y-m-d'), 'public');
                $payload['dokumen'] = $path;
            }
            if ($request->jam_masuk) {
                $payload['tanggal_masuk'] = date('Y-m-d H:i:s', strtotime($request->jam_masuk));
                if ($check) {
                    $payload['status_kehadiran'] = $check['status'];
                    $payload['terlambat'] = $check['terlambat'];
                }
            }

            // inser
            $insert = $this->modelAbsensi->create($payload);

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Convert time string to seconds
     * @param string $time (HH:MM:SS format)
     * @return int
     */
    function timeToSeconds($time) {
        list($hours, $minutes, $seconds) = explode(':', $time);
        return ($hours * 3600) + ($minutes * 60) + $seconds;
    }

    /**
     * Convert seconds to time format
     * @param int $seconds
     * @param bool $formatted - if true return formatted string (X jam Y menit Z detik), else HH:MM:SS
     * @return string
     */
    function secondsToTime($seconds, $formatted = false) {
        $seconds = abs((int)$seconds);
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($formatted) {
            return "$hours jam $minutes menit $secs detik";
        } else {
            return str_pad($hours, 2, '0', STR_PAD_LEFT) . ':' . 
                   str_pad($minutes, 2, '0', STR_PAD_LEFT) . ':' . 
                   str_pad($secs, 2, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Process attendance scan - all business logic moved from frontend
     * Determines check-in/check-out status, lateness, early leave, etc.
     * @param Request $request
     * @return array
     */
    function processScan($request)
    {
        try {
            // Get student by RFID
            $siswa = $this->modelSiswa->with('classRoomLatest.class')->whereHas('code', function ($query) use ($request) {
                $query->where('code', $request['rfid']);
            })->first();

            if (!$siswa) {
                return [
                    'status' => false,
                    'type' => 'error_siswa_not_found',
                    'message' => 'Kartu Siswa Anda Belum Terdaftar, Silahkan Hubungi Admin',
                    'data' => [
                        'rfid' => $request['rfid'],
                        'siswa_nama' => '',
                        'siswa_kelas' => '-',
                        'siswa_avatar' => Storage::url('avatar/user.png'),
                    ]
                ];
            }

            // Get schedule for today
            $day_of_week = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $today = Carbon::now()->dayOfWeek;
            $schedule = $this->attendanceSchedule
                ->where('school_institution_id', lembaga()->id)
                ->whereHas('scheduleType', function ($query) {
                    $query->where('code', 'ATTN');
                })
                ->where('day_of_week', $day_of_week[$today])
                ->first();

            // Jadwal khusus (ujian): rombel yang terdaftar di slot hari ini memakai jam slot dan
            // mengabaikan jadwal reguler (termasuk status libur). Job harian tidak memakai jadwal khusus.
            $slot = $request['scan'] != 'job' ? $this->specialSlotFor($siswa) : null;
            if ($slot && !$schedule) {
                $schedule = $this->fallbackSchedule();
            }

            if (!$schedule) {
                return [
                    'status' => false,
                    'type' => 'error_schedule_not_found',
                    'message' => 'Jadwal tidak ditemukan untuk hari ini.',
                    'data' => [
                        'rfid' => $request['rfid'],
                        'siswa_nama' => $siswa->name,
                        'siswa_kelas' => $siswa->current_class->name ?? '-',
                        'siswa_avatar' => Storage::url($siswa->avatar),
                    ]
                ];
            }

            // Check if today is holiday
            if (!$slot && $schedule->is_active == false) {
                return [
                    'status' => false,
                    'type' => 'error_holiday',
                    'message' => 'Tidak Diizinkan Absen di Hari Libur',
                    'data' => [
                        'rfid' => $request['rfid'],
                        'siswa_nama' => $siswa->name,
                        'siswa_kelas' => $siswa->current_class->name ?? '-',
                        'siswa_avatar' => Storage::url($siswa->avatar),
                    ]
                ];
            }

            // Get current attendance or create context for new one
            $today_date = date('Y-m-d');
            $currentAttendance = $this->modelAbsensi
                ->where('person_id', $siswa->code->id)
                ->whereDate('date', $today_date)
                ->first();

            // Determine if this is check-in or check-out
            $inOrOut = 'in'; // default
            if ($currentAttendance) {
                if ($currentAttendance->check_out !== null) {
                    // Already checked out - cannot scan again
                    return [
                        'status' => false,
                        'type' => 'error_already_checkout',
                        'message' => 'Anda sudah melakukan absen keluar',
                        'data' => [
                            'rfid' => $request['rfid'],
                            'siswa_nama' => $siswa->name,
                            'siswa_kelas' => $siswa->current_class->name ?? '-',
                            'siswa_avatar' => Storage::url($siswa->avatar),
                        ]
                    ];
                } elseif ($currentAttendance->check_in === null && $request['scan'] != 'job') {
                    // Baris hari ini sudah ada tapi belum punya check_in (Alpa dari job, Izin, Sakit):
                    // siswa belum scan masuk, jadi scan ini dihitung sebagai absen masuk.
                    $inOrOut = 'in';
                } else {
                    $inOrOut = 'out';
                }
            }


            // Current time
            $now = Carbon::now();
            $current_time = $now->format('H:i:s');

            // Jendela waktu absensi (lihat ScanDashboardServices::phase). Job harian tidak dibatasi.
            $phaseKey = null;
            $autoInOut = false;
            // Scan setelah presensi ditutup (diizinkan lewat AttendanceScanConfig):
            // $closedStatus = nilai kolom `status` utama; status_in/status_out tetap mengikuti jam.
            $closedStatus = null;
            if ($request['scan'] != 'job') {
                $phaseKey = $slot
                    ? $slot->phaseAt($now)
                    : (new ScanDashboardServices())->phase($schedule, $now)['key'];

                // Siswa belum check in (tidak ada baris / baris tanpa check_in) tetapi absen keluar
                // sudah dibuka: catat check in sekaligus check out (status Lambat).
                if ($inOrOut === 'in' && in_array($phaseKey, ['checkout_early', 'checkout'], true)) {
                    $autoInOut = true;
                    $inOrOut = 'out';
                }

                // Absen keluar sudah ditutup (fase 'done'): tetap boleh scan bila config mengizinkan.
                // Siswa yang belum check in dicatat check in + check out sekaligus.
                $afterCheckoutClosed = $phaseKey === 'done' && AttendanceScanConfig::allowAfterCheckOutClosed();
                if ($afterCheckoutClosed && $inOrOut === 'in') {
                    $autoInOut = true;
                    $inOrOut = 'out';
                }

                // Absen masuk sudah ditutup (fase 'checkin_closed'): tetap boleh check in bila config mengizinkan.
                $afterCheckinClosed = AttendanceScanConfig::allowAfterCheckInClosed();
                $closedAllowed = $afterCheckoutClosed
                    || ($phaseKey === 'checkin_closed' && $inOrOut === 'in' && $afterCheckinClosed);

                // Status utama untuk scan yang mencatat check in setelah jendelanya ditutup.
                // Di luar kasus ini (null) status tetap 'Hadir' seperti sebelumnya.
                $recordsCheckIn = $autoInOut || ($phaseKey === 'checkin_closed' && $inOrOut === 'in');
                if ($recordsCheckIn) {
                    if ($phaseKey === 'done') {
                        $closedStatus = $afterCheckoutClosed ? AttendanceScanConfig::statusAfterCheckOutClosed() : null;
                    } elseif ($afterCheckinClosed) {
                        $closedStatus = AttendanceScanConfig::statusAfterCheckInClosed();
                    }
                }

                // Baris yang sudah berstatus Izin / Sakit / Bebas tidak diubah menjadi Alpa/Hadir.
                if ($closedStatus !== null && $currentAttendance
                    && !in_array(strtolower(trim((string) $currentAttendance->status)), ['', 'alpa'], true)) {
                    $closedStatus = null;
                }

                $denied = $closedAllowed ? null : $this->scanWindowDenied($phaseKey, $inOrOut);
                if ($denied) {
                    return [
                        'status' => false,
                        'type' => $denied[0],
                        'message' => $denied[1],
                        'data' => [
                            'rfid' => $request['rfid'],
                            'siswa_nama' => $siswa->name,
                            'siswa_kelas' => $siswa->current_class->name ?? '-',
                            'siswa_avatar' => Storage::url($siswa->avatar),
                        ]
                    ];
                }
            }

            $check_in_time = ($inOrOut == 'in' || $autoInOut) ? $current_time : $currentAttendance->check_in;
            $check_out_time = $inOrOut == 'out' ? $current_time : null;

            // Time calculations
            // Jam acuan: slot jadwal khusus bila ada, selain itu jadwal reguler.
            $timing = $slot ?: $schedule;
            $schedule_start_seconds = $this->timeToSeconds($timing->start_time);
            $schedule_end_seconds = $this->timeToSeconds($timing->end_time);
            $current_seconds = $this->timeToSeconds($current_time);

            // status     : 'Hadir' untuk semua siswa yang scan (apa pun status_in-nya); 'Alpa' khusus job harian.
            // status_in  : On time / Toleransi / Lambat (diisi saat scan masuk)
            // status_out : On time / Lebih Awal (diisi saat scan keluar)
            $status_attendance = 'Hadir';
            $late_duration = null;
            $early_leave_duration = null;
            $status_in = null;
            $status_out = null;
            $sound_file = 'sound_hadir'; // default success sound
            $early_leave_duration_time = null;
            $late_duration_time = null;
            if ($inOrOut == 'in') {
                if ($request['scan'] == 'job') {
                    $status_attendance = 'Alpa';
                } else {
                    $status_attendance = 'Hadir';

                    if (!in_array($phaseKey, ['checkin_tolerance', 'checkin_urgent', 'checkin_closed'], true)) {
                        // On time (min_check_in .. start_time)
                        $status_in = 'On time';
                        $sound_file = 'sound_hadir';
                    } else {
                        // Toleransi (start_time .. tolerance_time) atau Lambat (tolerance_time .. dst, termasuk
                        // setelah absen masuk ditutup). Durasi dihitung dari start_time; kolom `status` utama
                        // Hadir, kecuali scan setelah ditutup (lihat $closedStatus).
                        $status_in = $phaseKey === 'checkin_tolerance' ? 'Toleransi' : 'Lambat';
                        $late_seconds = max(0, $current_seconds - $schedule_start_seconds);
                        $late_duration = $this->secondsToTime($late_seconds, true); // formatted
                        $late_duration_time = $this->secondsToTime($late_seconds, false); // HH:MM:SS
                        $sound_file = 'sound_lambat';
                    }
                }
            } else {
                if ($request['scan'] == 'job') {
                    return [
                        'status' => false,
                        'type' => 'error_already_checkout',
                        'message' => 'Tidak diizinkan absen keluar dari job',
                        'data' => ['rfid' => $request['rfid']]
                    ];
                } else {
                    // Check-out logic
                    if ($autoInOut) {
                        // Belum check in: tetap Hadir, status_in Lambat, durasi dihitung dari start_time.
                        $status_attendance = 'Hadir';
                        $late_seconds = max(0, $current_seconds - $schedule_start_seconds);
                        $late_duration = $this->secondsToTime($late_seconds, true);
                        $late_duration_time = $this->secondsToTime($late_seconds, false);
                        $status_in = 'Lambat';
                    } else {
                        $status_attendance = 'Hadir';
                        // status_in tetap sesuai saat scan masuk.
                        $status_in = $currentAttendance->status_in ?: 'On time';
                        $late_duration = $currentAttendance->late_duration; // Keep original
                    }
    
                    // Awal waktu check out (min_check_out .. end_time) = lebih awal; setelah end_time = tepat waktu.
                    if ($phaseKey !== 'checkout_early') {
                        $status_out = 'On time';
                        $sound_file = 'sound_hadir';
                    } else {
                        $status_out = 'Lebih Awal';
                        $early_seconds = $current_seconds - $schedule_end_seconds;
                        $early_leave_duration = $this->secondsToTime($early_seconds, true); // formatted
                        $early_leave_duration_time = $this->secondsToTime($early_seconds, false); // HH:MM:SS
                        $sound_file = 'sound_awal';
                    }

                    if ($autoInOut) {
                        $sound_file = 'sound_lambat';
                    }
                }
            }

            // Scan setelah presensi ditutup: kolom `status` utama mengikuti config; status_in/status_out
            // tetap hasil perhitungan jam di atas.
            if ($closedStatus !== null) {
                $status_attendance = $closedStatus;
                $sound_file = 'sound_lambat';
            }

            // Prepare response data for frontend display
            $response_data = [
                'rfid' => $request['rfid'],
                'in_or_out' => $inOrOut,
                'auto_in_out' => $autoInOut,
                'siswa_nama' => $siswa->name,
                'siswa_kelas' => $siswa->current_class->name ?? '-',
                'siswa_avatar' => Storage::url($siswa->avatar),
                'status_attendance' => $status_attendance,
                'closed_scan' => $closedStatus !== null,
                'closed_note' => $closedStatus !== null ? AttendanceScanConfig::closedNote() : null,
                'status_in' => $status_in,
                'status_out' => $status_out,
                'late_duration' => $late_duration,
                'late_duration_time' => $late_duration_time,
                'early_leave_duration' => $early_leave_duration,
                'early_leave_duration_time' => $early_leave_duration_time,
                'check_in_time' => Carbon::parse($check_in_time)->format('H:i:s'),
                'check_out_time' => $check_out_time ? Carbon::parse($check_out_time)->format('H:i:s') : null,
                'sound_file' => $sound_file,
                'special' => (bool) $slot,
                'special_slot_id' => $slot?->id,
                'timestamp' => $now->format('Y-m-d H:i:s'),
                'current_date_formatted' => $now->translatedFormat('l d F Y'), // Using Carbon's Indonesian locale
            ];

            return [
                'status' => true,
                'type' => 'success_scan',
                'message' => $closedStatus !== null
                    ? 'Scan berhasil setelah presensi ditutup. Status: ' . $closedStatus
                    : ($autoInOut
                        ? 'Scan Absen Masuk & Keluar Berhasil (terlambat, belum check in)'
                        : ($inOrOut == 'in' ? 'Scan Absen Masuk Berhasil' : 'Scan Absen Keluar Berhasil')),
                'data' => $response_data
            ];

        } catch (\Throwable $th) {
            return [
                'status' => false,
                'type' => 'error_system',
                'message' => 'Sistem gangguan: ' . $th->getMessage(),
                'data' => ['rfid' => $request['rfid']]
            ];
        }
    }

    /** Slot jadwal khusus hari ini untuk rombel siswa (null = pakai jadwal reguler). */
    protected function specialSlotFor($siswa): ?SpecialScheduleSlot
    {
        $institution = lembaga();
        $classId = $siswa->current_class->id ?? null;

        if (!$institution || !$classId) {
            return null;
        }

        return SpecialSchedule::slotFor($institution->id, (int) $classId, date('Y-m-d'));
    }

    /** Jadwal reguler apa saja (tipe ATTN) sebagai pengisi schedule_id bila hari ini tidak punya baris jadwal. */
    protected function fallbackSchedule(): ?AttendanceSchedule
    {
        return $this->attendanceSchedule->where('school_institution_id', lembaga()->id)
            ->whereHas('scheduleType', fn ($q) => $q->where('code', 'ATTN'))
            ->orderBy('id')
            ->first();
    }

    /**
     * Aturan scan per fase. Mengembalikan [type, pesan] bila ditolak, null bila diizinkan.
     *
     *  before_open     : check in & out ditolak
     *  checkin_early   : check in (tepat waktu)
     *  checkin         : check in (tepat waktu)
     *  checkin_urgent  : check in (toleransi)
     *  checkin_closed  : check in & out ditolak
     *  checkout_early  : check out (lebih awal); siswa yang belum check in = check in + out sekaligus (Lambat)
     *  checkout        : check out (tepat waktu); siswa yang belum check in = check in + out sekaligus (Lambat)
     *  done            : check in & out ditolak
     */
    protected function scanWindowDenied(string $phaseKey, string $inOrOut): ?array
    {
        switch ($phaseKey) {
            case 'before_open':
                return ['error_not_open', 'Absen masuk belum dibuka. Silakan tunggu hingga waktu check in dibuka.'];
            case 'checkin_closed':
                return ['error_closed', 'Absen masuk sudah ditutup. Absen keluar belum dibuka.'];
            case 'done':
                return ['error_closed', 'Waktu absensi telah berakhir.'];
        }

        $checkinPhases = ['checkin_early', 'checkin_tolerance', 'checkin_urgent'];

        if ($inOrOut === 'in' && !in_array($phaseKey, $checkinPhases, true)) {
            return ['error_closed', 'Absen masuk sudah ditutup.'];
        }
        if ($inOrOut === 'out' && in_array($phaseKey, $checkinPhases, true)) {
            return ['error_already_checkin', 'Anda sudah melakukan absen masuk. Absen keluar belum dibuka.'];
        }

        return null;
    }

    function summarySiswa($data)
    {
        $result = [];
        $no = 1;
        foreach ($data as $key => $group) {
            foreach ($group as $item) {
                $id = $item['id'];

                if (!isset($result[$id])) {
                    $absensi = $item;
                    
                    $absensi['absensi'] = $item['absensi'];
                    $absensi['summary'] = [
                        'h'     => $item['summary']['h'],
                        'a'     => $item['summary']['a'],
                        'i'     => $item['summary']['i'],
                        's'     => $item['summary']['s'],
                        'l'     => $item['summary']['l'],
                        'pc'    => $item['summary']['pc'],
                        'tw'    => $item['summary']['tw'],
                        'tap'   => $item['summary']['tap'],
                        'tjt'   => $this->timeToSeconds($item['summary']['tjt']),
                        'tjpc'  => $this->timeToSeconds($item['summary']['tjpc']),
                        'libur' => $item['summary']['libur'],
                    ];
                    $result[$id] = $absensi;
                } else {
                    $result[$id]['summary']['h']     += $item['summary']['h'];
                    $result[$id]['summary']['a']     += $item['summary']['a'];
                    $result[$id]['summary']['i']     += $item['summary']['i'];
                    $result[$id]['summary']['s']     += $item['summary']['s'];
                    $result[$id]['summary']['l']     += $item['summary']['l'];
                    $result[$id]['summary']['pc']    += $item['summary']['pc'];
                    $result[$id]['summary']['tw']    += $item['summary']['tw'];
                    $result[$id]['summary']['tap']   += $item['summary']['tap'];
                    $result[$id]['summary']['tjt']   += $this->timeToSeconds($item['summary']['tjt']);
                    $result[$id]['summary']['tjpc']  += $this->timeToSeconds($item['summary']['tjpc']);
                    $result[$id]['summary']['libur'] += $item['summary']['libur'];

                    $result[$id]['absensi'] = array_merge($result[$id]['absensi'], $item['absensi']);
                }
            }
        }
        return array_values($result);
    }

    function jsonData($request)
    {
        $year = $request->year ? $request->year : date('Y');
        $startMonth = $request->start ? $request->start : date('m', strtotime('-1 month'));
        $endMonth = $request->end ? $request->end : date('m', strtotime('-1 month'));
        
        $path_lembaga = "backupdb/".$year;
        $lembagas_local = Storage::disk('local')->directories($path_lembaga);
        $lembagas = [];
        $lembaga_aktif = "";
        foreach ($lembagas_local as $key => $value) {
            $lembagas[] = str_replace($path_lembaga."/",'',$value);
            if ($key == 0) {
                $lembaga_aktif = str_replace($path_lembaga."/",'',$value);
            }
        }
        $lembaga_aktif = $request->lembaga ? $request->lembaga : $lembaga_aktif;

        $path_kelas = "backupdb/".$year."/".$lembaga_aktif;
        $kelass_local = Storage::disk('local')->directories($path_kelas);
        $kelass = [];
        $kelas_aktif = "";
        foreach ($kelass_local as $key => $value) {
            $kelass[] = str_replace($path_kelas."/",'',$value);
            if ($key == 0) {
                $kelas_aktif = str_replace($path_kelas."/",'',$value);
            }
        }
        $kelas_aktif = $request->kelas ? $request->kelas : $kelas_aktif;

        $path_month_exists = "backupdb/".$year."/".$lembaga_aktif."/".$kelas_aktif;
        $month_existss_local = Storage::disk('local')->directories($path_month_exists);
        $month_existss = [];
        foreach ($month_existss_local as $key => $value) {
            $month_existss[] = str_replace($path_month_exists."/",'',$value);
        }

        if ($startMonth < 01 || $endMonth > 12) {
            return [
                'kelas'             => $kelass,
                'kelas_aktif'       => $kelas_aktif,
                'lembaga'           => $lembagas,
                'lembaga_aktif'     => $lembaga_aktif,
                'exists'            => $month_existss,
                'range'             => ['start' => '01', 'end' => '01'],
                'data'              => []
            ];
        } else {
            $months = [];
            if ($startMonth > $endMonth) {
                return [
                    'kelas'             => $kelass,
                    'kelas_aktif'       => $kelas_aktif,
                    'lembaga'           => $lembagas,
                    'lembaga_aktif'     => $lembaga_aktif,
                    'exists'            => $month_existss,
                    'range'             => ['start' => '01', 'end' => '01'],
                    'data'              => []
                ];
            } else {
                for ($i=$startMonth; $i <= $endMonth; $i++) {
                    $months[] = str_pad($i, 2, '0', STR_PAD_LEFT);
                }
            }
        }

        // dd($months);


        // return $months;
        $siswas = [];

        // return $kelas_aktif;
        // $bulan = "backupdb/".$year."/".$lembaga_aktif."/".$kelas_aktif."/01";
        // $siswaNis = Storage::disk('local')->allFiles($bulan);
        // return $siswaNis;

        $month_ranges = [];
        foreach ($months as $k1 => $v1) {
            $bulan = "backupdb/".$year."/".$lembaga_aktif."/".$kelas_aktif."/".$v1;
            // return $bulan;
            $siswaNis = Storage::disk('local')->allFiles($bulan);
            // return $siswaNis;
            foreach ($siswaNis as $k2 => $v2) {
                $jsonAll = json_decode(Storage::get($v2), true);
                $nis = str_replace('.json','',str_replace($bulan.'/','',$v2));
                $siswas[$nis][$v1] = $jsonAll;
                $month_ranges[$v1] = $v1;
            }
        }


        $range['start'] = $startMonth;
        $range['end'] = $endMonth;
        foreach ($month_ranges as $key => $value) {
            if ($key == 0) {
                $range['start'] = $value;
            }
            $range['end'] = $value;
        }
        return [
            'kelas'             => $kelass,
            'kelas_aktif'       => $kelas_aktif,
            'lembaga'           => $lembagas,
            'lembaga_aktif'     => $lembaga_aktif,
            'exists'            => $month_existss,
            'range'             => $range,
            'data'              => $this->summarySiswa($siswas)
        ];
    }

    function historyDetail($id, $request) 
    {
        $jsonAll = $this->jsonData($request);
        $data['exists']         = $jsonAll['exists'];
        $data['range']          = $jsonAll['range'];
        $data['lembaga']        = $jsonAll['lembaga'];
        $data['lembaga_aktif']  = $jsonAll['lembaga_aktif'];
        $data['kelas']          = $jsonAll['kelas'];
        $data['kelas_aktif']    = $jsonAll['kelas_aktif'];
        $siswa = [];
        foreach ($jsonAll['data'] as $key => $value) {
            if($value['nomor_induk_siswa'] == $id){
                $siswa = $value;
                break;
            }
        }
        $data['data'] = $siswa;
        return $data;
        

        $year = $request->year ? $request->year : date('Y');
        $month = $request->month ? $request->month : date('m', strtotime('-1 month'));
        $path = 'public/backupdb/'.$year.'/'.$month.'.json';
        if (Storage::exists($path)) {
            $data = json_decode(Storage::get($path), true);
            foreach ($data as $key => $value) {
                if($value['id'] == $id){
                    return $value;
                }
            }
            return [];
        }else {
            return [];
        }
    }

    function edit($id)
    {
        return $this->modelAbsensi->find($id);    
    }

    function update($request ,$id)
    {
        try {
            DB::beginTransaction();

            $find = $this->modelAbsensi->find($id);

            // Payload insert
            $payload = $this->modelAbsensi->rawPayloadUpdate($request, $find);
            
            // inser
            $find->update($payload);

            // Data absensi berubah -> poin ikut dihitung ulang (transaksi + rekap).
            (new AttendancePointServices())->sync($find);

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }
    
}