<?php

namespace App\Console\Schedules;

use App\Jobs\Attendance\GenerateAlphaAttendanceJob;
use App\Jobs\Attendance\ProcessAlphaAttendanceJob;
use App\Jobs\Attendance\ProcessAutomaticAttendanceJob;
use Illuminate\Support\Facades\Schedule;

class AttendanceSchedule
{
    public static function register(): void
    {
        // Presensi otomatis: siswa pada grup Presensi Otomatis (aktif) dicatat hadir tanpa scan.
        // Jadwal harian (hari aktif, jam buka/tutup) tetap mengikuti core_attendance_schedules.
        Schedule::job(new ProcessAutomaticAttendanceJob)
            ->everyMinute()
            ->withoutOverlapping()
            ->name('attendance:process-automatic')
            ->description('Presensi otomatis)');

        // Alpa: setelah presensi hari itu ditutup, siswa tanpa absensi dientri Alpa (Bebas pada Kalender Akademik).
        Schedule::job(new ProcessAlphaAttendanceJob)
            ->everyMinute()
            ->withoutOverlapping()
            ->name('attendance:process-alpha')
            ->description('Presensi alpa)');
    }
}