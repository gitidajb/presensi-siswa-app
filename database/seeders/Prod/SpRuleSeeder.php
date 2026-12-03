<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpRuleSeeder extends Seeder
{
    public function run(): void
    {
        $schools = DB::table('sys_school_institutions')->whereNull('deleted_at')->pluck('id');
        if ($schools->isEmpty()) {
            $this->command?->warn('Tidak ada data sys_school_institutions, seeder dilewati.');
            return;
        }

        // Ambang poin bersifat contoh; sesuaikan dengan tata tertib sekolah.
        $data = [
            ['code' => 'SP1', 'name' => 'Surat Peringatan 1', 'sp_level' => 1, 'points' => 50,  'description' => 'Peringatan tertulis pertama; siswa dan orang tua/wali dipanggil untuk pembinaan.'],
            ['code' => 'SP2', 'name' => 'Surat Peringatan 2', 'sp_level' => 2, 'points' => 100, 'description' => 'Peringatan tertulis kedua; pembinaan lanjutan oleh guru BK bersama orang tua/wali.'],
            ['code' => 'SP3', 'name' => 'Surat Peringatan 3', 'sp_level' => 3, 'points' => 150, 'description' => 'Peringatan tertulis terakhir; ditangani pimpinan sekolah dan dapat berujung sanksi lanjutan.'],
        ];

        $now = now();
        foreach ($schools as $schoolId) {
            foreach ($data as $row) {
                DB::table('edu_sp_rules')->updateOrInsert(
                    ['school_institution_id' => $schoolId, 'code' => $row['code']],
                    $row + ['is_active' => true, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        $this->command?->info('SpRuleSeeder selesai (' . $schools->count() . ' lembaga).');
    }
}
