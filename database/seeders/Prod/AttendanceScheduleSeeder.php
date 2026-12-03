<?php

namespace Database\Seeders\Prod;

use App\Models\Core\AttendanceSchedule;
use App\Models\Core\ScheduleType;
use App\Models\Sys\SchoolInstitution;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {       
        
        $scheduleTypes = [
            ['name' => 'ABSENSI', 'code' => 'ATTN', 'school_institution_id' => 1, 'created_by' => 1],
            ['name' => 'JURNAL', 'code' => 'JRL', 'school_institution_id' => 1, 'created_by' => 1],
        ];

        foreach ($scheduleTypes as $type) {
            ScheduleType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }

        // Nilai awal; bisa diubah dari menu Jadwal Absen.
        $default = [
            'start_time' => '07:00', 'end_time' => '12:00',
            'tolerance_time' => '07:15',
            'min_check_in' => '06:00', 'max_check_in' => '09:00',
            'min_check_out' => '11:45', 'max_check_out' => '14:00',
            'is_active' => true,
        ];
        $empty = [
            'start_time' => null, 'end_time' => null, 'tolerance_time' => null,
            'min_check_in' => null, 'max_check_in' => null,
            'min_check_out' => null, 'max_check_out' => null,
            'is_active' => false,
        ];

        $schedules = [
            ['day_of_week' => 1] + $default, // Senin
            ['day_of_week' => 2] + $default, // Selasa
            ['day_of_week' => 3] + $default, // Rabu
            ['day_of_week' => 4] + $default, // Kamis
            ['day_of_week' => 5] + $default, // Jumat
            ['day_of_week' => 6] + $default, // Sabtu
            ['day_of_week' => 7] + $empty,   // Minggu
        ];

        foreach (SchoolInstitution::all() as $key => $value) {
            foreach ($schedules as $schedule) {
                // DB::table('core_attendance_schedules')->updateOrCreate(
                AttendanceSchedule::updateOrCreate(
                    [
                        'school_institution_id' => 1,
                        'day_of_week' => $schedule['day_of_week'],
                        'school_institution_id' => $value->id,
                    ],
                    [
                        'school_institution_id' => $value->id,
                        'schedule_type_id' => 1, // Assuming 1 is the ID for 'Regular'
                        'day_of_week' => $schedule['day_of_week'],
                        'start_time' => $schedule['start_time'],
                        'end_time' => $schedule['end_time'],
                        'tolerance_time' => $schedule['tolerance_time'],
                        'min_check_in' => $schedule['min_check_in'],
                        'max_check_in' => $schedule['max_check_in'],
                        'min_check_out' => $schedule['min_check_out'],
                        'max_check_out' => $schedule['max_check_out'],
                        'is_active' => $schedule['is_active'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

    }
}