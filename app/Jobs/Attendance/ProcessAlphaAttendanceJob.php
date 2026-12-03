<?php

namespace App\Jobs\Attendance;

use App\Services\Core\AttendanceAlphaProcessServices;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Entri Alpa untuk siswa yang tidak punya absensi setelah presensi hari itu ditutup
 * (dijadwalkan setiap menit, lihat App\Console\Schedules\AttendanceSchedule).
 */
class ProcessAlphaAttendanceJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 55;

    public int $uniqueFor = 55;

    public function handle(AttendanceAlphaProcessServices $service): void
    {
        $service->runAlpha();
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ProcessAlphaAttendanceJob gagal', ['message' => $e->getMessage()]);
    }
}
