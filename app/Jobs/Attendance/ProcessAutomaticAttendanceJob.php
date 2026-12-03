<?php

namespace App\Jobs\Attendance;

use App\Services\Core\AttendanceAutomaticProcessServices;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Presensi otomatis siswa pada grup Presensi Otomatis (dijadwalkan setiap menit,
 * lihat App\Console\Schedules\AttendanceSchedule).
 */
class ProcessAutomaticAttendanceJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    /** Satu eksekusi saja; menit berikutnya akan mengulang dengan sendirinya. */
    public int $tries = 1;

    public int $timeout = 55;

    /** Cegah job menumpuk bila antrean lambat. */
    public int $uniqueFor = 55;

    public function handle(AttendanceAutomaticProcessServices $service): void
    {
        $service->run();
    }

    /** Dicatat ke log; menit berikutnya job dijadwalkan lagi secara otomatis. */
    public function failed(\Throwable $e): void
    {
        Log::error('ProcessAutomaticAttendanceJob gagal', ['message' => $e->getMessage()]);
    }
}
