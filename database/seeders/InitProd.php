<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InitProd extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            Prod\UserSeeder::class,
            Prod\ConfigSeeder::class,
            Prod\AttendanceScheduleSeeder::class,
            Prod\MataPelajaranSeeder::class,
            Prod\StudentSeeder::class,
            Prod\ClassroomSeeder::class,
            Prod\PpdbSettingSeeder::class,
            Prod\PortalSeeder::class,
            Prod\NewsSeeder::class,
            Prod\DisciplineSeeder::class
        ]);
    }
}
