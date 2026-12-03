<?php

namespace Database\Seeders\Prod;

use App\Models\Edu\Subject;
use App\Models\Sys\SchoolInstitution;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MataPelajaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $subjects = [
            ['code' => 'PAI', 'name' => 'Pendidikan Agama dan Budi Pekerti', 'description' => 'Pelajaran agama untuk siswa SMP'],
            ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila dan Kewarganegaraan', 'description' => 'Pembelajaran kewarganegaraan'],
            ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'description' => 'Pelajaran bahasa nasional'],
            ['code' => 'BING', 'name' => 'Bahasa Inggris', 'description' => 'Dasar bahasa Inggris'],
            ['code' => 'MTK', 'name' => 'Matematika', 'description' => 'Pelajaran matematika dasar SMP'],
            ['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'description' => 'Pelajaran sains dasar'],
            ['code' => 'IPS', 'name' => 'Ilmu Pengetahuan Sosial', 'description' => 'Pelajaran sosial dasar'],
            ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'description' => 'Pelajaran olahraga dan kesehatan'],
            ['code' => 'SBD', 'name' => 'Seni Budaya', 'description' => 'Pelajaran seni dan budaya'],
            ['code' => 'TIK', 'name' => 'Informatika', 'description' => 'Pelajaran teknologi dan komputer'],
            ['code' => 'MULOK', 'name' => 'Muatan Lokal', 'description' => 'Pelajaran khusus daerah'],
        ];

        foreach (SchoolInstitution::all() as $key => $value) {
            foreach ($subjects as $sub) {
                Subject::updateOrInsert(
                    [
                        'school_institution_id' => $value->id,
                        'code' => $sub['code']
                    ],[
                        'name' => $sub['name'],
                        'description' => $sub['description'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'created_by' => 1,
                    ]
                );
            }
        }
    }
}
