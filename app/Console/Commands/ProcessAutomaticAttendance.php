<?php

namespace App\Console\Commands;

use App\Jobs\Attendance\ProcessAutomaticAttendanceJob;
use App\Services\Core\AttendanceAutomaticProcessServices;
use Illuminate\Console\Command;

class ProcessAutomaticAttendance extends Command
{
    protected $signature = 'attendance:run-automatic
                            {--queue : Kirim ke antrean (queue) alih-alih dijalankan langsung}';

    protected $description = 'Jalankan presensi otomatis sekarang (scheduler menjalankannya via queue tiap menit)';

    public function handle(AttendanceAutomaticProcessServices $service): int
    {
        // Mode antrean: sama persis dengan yang dilakukan scheduler tiap menit.
        if ($this->option('queue')) {
            ProcessAutomaticAttendanceJob::dispatch();
            $this->info('Job dikirim ke antrean. Pastikan "php artisan queue:work" berjalan.');

            return self::SUCCESS;
        }

        $summary = $service->run();

        $this->table(
            ['Status', 'Tahap', 'Kandidat', 'Dibuat', 'Diperbarui', 'Gagal', 'Bebas'],
            [[
                $summary['status'],
                $summary['stage'] ?? '-',
                $summary['candidates'],
                $summary['created'],
                $summary['updated'],
                $summary['failed'],
                $summary['exempt'],
            ]]
        );

        return self::SUCCESS;
    }
}