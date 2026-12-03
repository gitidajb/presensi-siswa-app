<?php

namespace App\Services\Std;

use App\Models\Core\Attendance;
use App\Models\Core\AttendanceSchedule;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Services\Core\AttendanceServices as CoreAttendanceServices;
use App\Services\Edu\AttendancePointServices;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * CRUD absensi siswa dengan input manual (std-attendance).
 *
 * Memakai ulang logika snapshot dari Core\AttendanceServices (siswa, kelas, semester,
 * tahun ajaran, jadwal) supaya data manual konsisten dengan absensi hasil scan RFID
 * dan terbaca oleh halaman Ringkasan Absensi.
 */
class AttendanceManualServices extends CoreAttendanceServices
{
    public const STATUSES = ['Hadir', 'Toleransi', 'Lambat', 'Izin', 'Sakit', 'Alpa'];
    public const FILTER_STATUSES = ['Hadir', 'Toleransi', 'Lambat', 'Lebih Awal', 'Izin', 'Sakit', 'Alpa', 'Bebas'];

    public const METHOD = 'MANUAL';

    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** Status yang disimpan di kolom `status`. */
    public const DB_STATUSES = ['Hadir', 'Sakit', 'Izin', 'Alpa'];

    /** Status form yang dihitung hadir (punya jam masuk/pulang). */
    public const PRESENT_STATUSES = ['Hadir', 'Toleransi', 'Lambat'];

    /** Status form -> status_in. */
    public const STATUS_IN = ['Hadir'     => 'On Time', 'Toleransi' => 'Toleransi', 'Lambat'    => 'Lambat'];
    // ------------------------------------------------------------------
    // DATA PENDUKUNG FORM
    // ------------------------------------------------------------------

    /** Siswa aktif yang punya data person (kartu) di lembaga aktif. */
    public function studentOptions()
    {
        return Student::with('classRoomLatest.class:id,name')
            ->where('school_institution_id', lembaga()->id)
            ->where('status', 'Aktif')
            ->whereHas('code')
            ->orderBy('name')
            ->get(['id', 'name', 'nisn']);
    }

    // ------------------------------------------------------------------
    // CREATE
    // ------------------------------------------------------------------

    public function store($request)
    {
        try {
            $attendance = DB::transaction(function () use ($request) {
                $student  = $this->resolveStudent($request->student_id);
                $person   = $this->resolvePerson($student);
                $schedule = $this->resolveSchedule($request->date);

                $this->assertNotDuplicate($person->id, $request->date);

                $payload = $this->buildPayload($request, $schedule);
                $payload['school_institution_id'] = lembaga()->id;
                $payload['person_id']             = $person->id;
                $payload['schedule_id']           = $schedule->id;
                $payload['method']                = self::METHOD;

                if ($request->hasFile('document')) {
                    $payload['documents'] = $this->storeDocument($request);
                }

                $attendance = Attendance::create($payload);

                $this->useAcademicPeriod($request->academic_year_id, $request->semester_id);
                $this->saveAttendanceSnapshots($attendance, $student, $schedule);

                // Poin absensi: satu transaksi per aturan + rekap poin siswa (satu transaksi DB dengan absensi).
                (new AttendancePointServices())->sync($attendance);

                return $attendance;
            });

            return $this->responseSuccess(200, 'Success.', $attendance);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $th) {
            Log::error('Absensi manual: gagal menyimpan', ['message' => $th->getMessage()]);

            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    // ------------------------------------------------------------------
    // READ (satu data, untuk form edit)
    // ------------------------------------------------------------------

    public function edit($id)
    {
        $attendance = $this->findOrFail($id, ['person', 'studentSnapshot', 'classroomSnapshot', 'semesterSnapshot', 'academicYearSnapshot']);

        return [
            'id'               => $attendance->id,
            'student_id'       => $attendance->studentSnapshot?->student_id,
            'student_name'     => $attendance->studentSnapshot?->name,
            'class_name'       => $attendance->classroomSnapshot?->name,
            'date'             => Carbon::parse($attendance->date)->format('Y-m-d'),
            'status'           => $this->formStatus($attendance),
            'status_in'        => $attendance->status_in,
            'status_out'       => $attendance->status_out,
            'check_in'         => $attendance->check_in ? Carbon::parse($attendance->check_in)->format('H:i') : null,
            'check_out'        => $attendance->check_out ? Carbon::parse($attendance->check_out)->format('H:i') : null,
            'note'             => $attendance->note,
            'document_url'     => $attendance->documents ? asset('storage/' . $attendance->documents) : null,
            'academic_year_id' => $attendance->academicYearSnapshot?->academic_year_id,
            'semester_id'      => $attendance->semesterSnapshot?->semester_id,
            'method'           => $attendance->method,
        ];
    }

    /**
     * Status untuk form: kolom `status` hanya menyimpan Hadir/Izin/Sakit/Alpa, sedangkan
     * Toleransi & Lambat tersimpan di status_in. Tanpa pemetaan ini, mengedit absensi Lambat
     * akan mengembalikannya ke Hadir dan poinnya ikut berubah.
     */
    protected function formStatus(Attendance $attendance): string
    {
        if ($attendance->status === 'Hadir') {
            return match (strtolower(trim((string) $attendance->status_in))) {
                'toleransi' => 'Toleransi',
                'lambat'    => 'Lambat',
                default     => 'Hadir',
            };
        }

        return (string) $attendance->status;
    }

    // ------------------------------------------------------------------
    // UPDATE
    // ------------------------------------------------------------------

    public function update($request, $id)
    {
        try {
            $attendance = DB::transaction(function () use ($request, $id) {
                $attendance = $this->findOrFail($id, ['person', 'semesterSnapshot', 'academicYearSnapshot']);

                $student  = $this->resolveStudent($request->student_id);
                $person   = $this->resolvePerson($student);
                $schedule = $this->resolveSchedule($request->date);

                $this->assertNotDuplicate($person->id, $request->date, $attendance->id);

                $payload = $this->buildPayload($request, $schedule);
                $payload['person_id']   = $person->id;
                $payload['schedule_id'] = $schedule->id;
                $payload['method']      = self::METHOD;

                // Dokumen: hanya Izin/Sakit. Berkas baru menggantikan yang lama.
                $oldDocument = $attendance->documents;
                if (!in_array($request->status, ['Izin', 'Sakit'], true)) {
                    $payload['documents'] = null;
                } elseif ($request->hasFile('document')) {
                    $payload['documents'] = $this->storeDocument($request);
                }

                // Snapshot bersifat riwayat: hanya yang datanya berubah yang diambil ulang.
                $reset = [];
                if ((int) $attendance->person_id !== (int) $person->id) {
                    $reset[] = 'attendance_student_snapshot_id';
                    $reset[] = 'attendance_classroom_snapshot_id';
                }
                if ((int) $attendance->schedule_id !== (int) $schedule->id || Carbon::parse($attendance->date)->format('Y-m-d') !== $request->date) {
                    $reset[] = 'attendance_schedule_snapshot_id';
                }
                $yearId     = $request->academic_year_id ?: AcademicYear::where('status', 'Active')->value('id');
                $semesterId = $request->semester_id ?: Semester::where('status', 'Active')->value('id');
                if ($attendance->academicYearSnapshot?->academic_year_id != $yearId) {
                    $reset[] = 'attendance_academic_year_snapshot_id';
                }
                if ($attendance->semesterSnapshot?->semester_id != $semesterId) {
                    $reset[] = 'attendance_semester_snapshot_id';
                }

                $attendance->fill($payload);
                foreach ($reset as $column) {
                    $attendance->{$column} = null;
                }
                $attendance->save();

                $this->useAcademicPeriod($request->academic_year_id, $request->semester_id);
                $this->saveAttendanceSnapshots($attendance, $student, $schedule);

                // Absensi diedit (status, jam, siswa, tanggal, semester/tahun ajaran): poin dihitung ulang,
                // transaksi diperbarui/dihapus dan rekap poin disesuaikan selisihnya.
                (new AttendancePointServices())->sync($attendance);

                if ($oldDocument && $oldDocument !== $attendance->documents) {
                    Storage::disk('public')->delete($oldDocument);
                }

                return $attendance;
            });

            return $this->responseSuccess(200, 'Success.', $attendance);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $th) {
            Log::error('Absensi manual: gagal mengubah', ['id' => $id, 'message' => $th->getMessage()]);

            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    // ------------------------------------------------------------------
    // DELETE (soft delete: riwayat tetap tersimpan)
    // ------------------------------------------------------------------

    public function destroy($id)
    {
        try {
            $attendance = DB::transaction(function () use ($id) {
                $attendance = $this->findOrFail($id);

                // Attendance::deleting hanya mengisi atribut di memori; simpan dulu agar tercatat.
                $attendance->forceFill(['deleted_by' => auth()->id()])->saveQuietly();
                $attendance->delete();

                // Absensi dihapus: tarik poinnya dari rekap dan hapus transaksinya.
                (new AttendancePointServices())->revoke($attendance->id);

                return $attendance;
            });

            return $this->responseSuccess(200, 'Data absensi berhasil dihapus.', $attendance);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    // ------------------------------------------------------------------
    // HELPER
    // ------------------------------------------------------------------

    protected function findOrFail($id, array $with = []): Attendance
    {
        return Attendance::with($with)
            ->where('school_institution_id', lembaga()->id)
            ->findOrFail($id);
    }

    protected function resolveStudent($studentId): Student
    {
        $student = Student::where('school_institution_id', lembaga()->id)->find($studentId);

        if (!$student) {
            throw ValidationException::withMessages(['student_id' => 'Siswa tidak ditemukan di lembaga ini.']);
        }

        return $student;
    }

    protected function resolvePerson(Student $student)
    {
        $person = $student->code;

        if (!$person) {
            throw ValidationException::withMessages(['student_id' => 'Siswa ini belum memiliki data kartu (person), sehingga belum bisa diabsen.']);
        }

        return $person;
    }

    /** Jadwal absensi (tipe ATTN) pada hari dari tanggal yang dipilih. */
    protected function resolveSchedule(string $date): AttendanceSchedule
    {
        $day = self::DAYS[Carbon::parse($date)->dayOfWeek];

        $schedule = AttendanceSchedule::where('school_institution_id', lembaga()->id)
            ->whereHas('scheduleType', fn ($q) => $q->where('code', 'ATTN'))
            ->where('day_of_week', $day)
            ->first();

        if (!$schedule) {
            throw ValidationException::withMessages(['date' => "Jadwal absensi hari {$day} belum diatur."]);
        }

        return $schedule;
    }

    /** Satu absensi per siswa per hari. */
    protected function assertNotDuplicate(int $personId, string $date, ?int $ignoreId = null): void
    {
        $exists = Attendance::where('person_id', $personId)
            ->whereDate('date', $date)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'student_id' => 'Absensi siswa ini pada tanggal tersebut sudah ada. Ubah data yang sudah ada lewat tombol edit.',
            ]);
        }
    }

    /**
     * Kolom yang bergantung pada status, jam, dan jadwal.
     * Durasi terlambat dihitung dari jam mulai jadwal (status Toleransi & Lambat); durasi lebih awal
     * dari selisih jam pulang jadwal.
     */
    protected function buildPayload($request, AttendanceSchedule $schedule): array
    {
        $formStatus = $request->status;
        $isPresent  = in_array($formStatus, self::PRESENT_STATUSES, true);
        $dbStatus   = $isPresent ? 'Hadir' : $formStatus; // Toleransi & Lambat -> Hadir

        $checkIn  = $isPresent ? $this->normalizeTime($request->check_in) : null;
        $checkOut = $isPresent ? $this->normalizeTime($request->check_out) : null;

        $late  = null;
        $early = null;

        if ($checkIn && in_array($formStatus, ['Toleransi', 'Lambat'], true)) {
            $seconds = $this->seconds($checkIn) - $this->seconds($schedule->start_time);
            $late    = $seconds > 0 ? $this->secondsToTime($seconds) : null;
        }
        if ($checkOut) {
            $seconds = $this->seconds($schedule->end_time) - $this->seconds($checkOut);
            $early   = $seconds > 0 ? $this->secondsToTime($seconds) : null;
        }

        // status_in: On Time / Toleransi / Lambat, hanya bila ada jam masuk.
        // status_out: On Time / Lebih Awal, hanya bila ada jam pulang.
        $statusIn  = $checkIn ? self::STATUS_IN[$formStatus] : null;
        $statusOut = $checkOut ? ($early ? 'Lebih Awal' : 'On Time') : null;

        return [
            'date'                 => $request->date,
            'status'               => $dbStatus,
            'status_in'            => $statusIn,
            'status_out'           => $statusOut,
            'check_in'             => $checkIn ? "{$request->date} {$checkIn}" : null,
            'check_out'            => $checkOut ? "{$request->date} {$checkOut}" : null,
            'late_duration'        => $late,
            'early_leave_duration' => $early,
            'note'                 => $request->note,
        ];
    }

    protected function normalizeTime(?string $time): ?string
    {
        if (!$time) {
            return null;
        }

        return strlen($time) === 5 ? $time . ':00' : $time;
    }

    protected function seconds(string $time): int
    {
        [$h, $m, $s] = array_pad(explode(':', $time), 3, 0);

        return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
    }

    protected function storeDocument($request): string
    {
        return $request->file('document')->store(
            'dokumen/' . strtolower($request->status) . '/' . $request->date,
            'public'
        );
    }

    /**
     * Tahun ajaran & semester untuk snapshot: pilihan di form, atau yang aktif bila kosong.
     * (Core\AttendanceServices membaca dari $activeAcademic; false = tidak ada.)
     */
    protected function useAcademicPeriod($yearId, $semesterId): void
    {
        $year     = $yearId ? AcademicYear::find($yearId) : AcademicYear::where('status', 'Active')->first();
        $semester = $semesterId ? Semester::find($semesterId) : Semester::where('status', 'Active')->first();

        $this->activeAcademic = [
            'year'     => $year ?: false,
            'semester' => $semester ?: false,
        ];
    }
}