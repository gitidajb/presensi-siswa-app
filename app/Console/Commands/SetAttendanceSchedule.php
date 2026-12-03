<?php

namespace App\Console\Commands;

use App\Services\Core\AttendanceScheduleServices;
use Illuminate\Console\Command;

class SetAttendanceSchedule extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:set-schedule {--default : Menggunakan jadwal kehadiran default}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set jadwal kehadiran';

    /**
     * Execute the console command.
     */
    public function handle(AttendanceScheduleServices $service)
    {
        $isDefault = $this->option('default'); // true jika --default dipakai, false jika tidak
        // Sesuaikan parameter method service jika dibutuhkan, misalnya:
        $summary = $service->updateAttendanceSchedule($isDefault);

        $this->table(
            ['MIN CHECK IN', 'CHECK IN', 'TOLERANCE', 'MAX CHECK IN', 'MIN CHECK OUT', 'CHECK OUT', 'MAX CHECK OUT'],
            [[
                $summary['min_check_in'],
                $summary['start_time'],
                $summary['tolerance_time'],
                $summary['max_check_in'],
                $summary['min_check_out'],
                $summary['end_time'],
                $summary['max_check_out'],
            ]]
        );

        return self::SUCCESS;
    }
}
