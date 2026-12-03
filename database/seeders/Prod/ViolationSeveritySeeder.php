<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ViolationSeveritySeeder extends Seeder
{
    public function run(): void
    {
        $schools = DB::table('sys_school_institutions')->whereNull('deleted_at')->pluck('id');
        if ($schools->isEmpty()) {
            $this->command?->warn('Tidak ada data sys_school_institutions, seeder dilewati.');
            return;
        }

        $data = [
            ['code' => 'RINGAN', 'name' => 'Pelanggaran Ringan', 'description' => 'Pelanggaran tata tertib yang dampaknya kecil dan cukup dibina oleh guru atau wali kelas.'],
            ['code' => 'SEDANG', 'name' => 'Pelanggaran Sedang', 'description' => 'Pelanggaran yang mengganggu ketertiban atau kegiatan belajar dan perlu penanganan guru BK.'],
            ['code' => 'BERAT',  'name' => 'Pelanggaran Berat',  'description' => 'Pelanggaran serius yang merugikan diri sendiri, orang lain, atau nama baik sekolah.'],
        ];

        $now = now();
        foreach ($schools as $schoolId) {
            foreach ($data as $row) {
                DB::table('edu_violation_severities')->updateOrInsert(
                    ['school_institution_id' => $schoolId, 'code' => $row['code']],
                    $row + ['is_active' => true, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        $this->command?->info('ViolationSeveritySeeder selesai (' . $schools->count() . ' lembaga).');
    }
}
