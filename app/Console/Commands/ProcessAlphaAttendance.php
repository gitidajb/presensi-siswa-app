<?php

namespace App\Console\Commands;

use App\Jobs\Attendance\ProcessAlphaAttendanceJob;
use App\Services\Core\AttendanceAlphaProcessServices;
use Illuminate\Console\Command;

class ProcessAlphaAttendance extends Command
{
    protected $signature = 'attendance:run-alpha
                            {--queue : Kirim ke antrean (queue) alih-alih dijalankan langsung}';

    protected $description = 'Entri Alpa untuk siswa tanpa absensi setelah presensi ditutup (scheduler menjalankannya via queue tiap menit)';

    public function handle(AttendanceAlphaProcessServices $service): int
    {
        if ($this->option('queue')) {
            ProcessAlphaAttendanceJob::dispatch();
            $this->info('Job dikirim ke antrean. Pastikan "php artisan queue:work" berjalan.');

            return self::SUCCESS;
        }

        $summary = $service->runAlpha();

        $this->table(
            ['Status', 'Fase', 'Pemicu', 'Dientri', 'Bebas', 'Gagal'],
            [[
                $summary['status'],
                $summary['phase'] ?? '-',
                $summary['trigger'],
                $summary['created'],
                $summary['exempt'],
                $summary['failed'],
            ]]
        );

        return self::SUCCESS;
    }
}