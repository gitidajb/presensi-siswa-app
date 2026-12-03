<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Penempatan siswa ke kelas (std_student_classrooms) + riwayat rombel (std_student_enrollments),
 * sesuai sheet Excel. Semua rombel ditempatkan di tahun ajaran 2026/2027 semester GANJIL.
 *
 * Siswa dicari lewat registration_number (kelas X) atau nipd (kelas XI/XII), sama seperti StudentSeeder.
 */
class ClassroomSeeder extends Seeder
{
    public function run(): void
    {
        $data          = json_decode(file_get_contents(database_path('seeders/Prod/datajson.json')), true);
        $institutionId = DB::table('sys_school_institutions')->where('name', 'SMK MEMBAUL ULUM BATA BATA')->value('id');
        $userId        = DB::table('users')->orderBy('id')->value('id');
        $now           = now();

        $classIds  = DB::table('std_classes')->where('school_institution_id', $institutionId)->pluck('id', 'code');
        $classNames = DB::table('std_classes')->where('school_institution_id', $institutionId)->pluck('name', 'code');
        $yearIds   = DB::table('sys_academic_years')->pluck('id', 'code');
        $semesterIds = DB::table('sys_semesters')->pluck('id', 'name');

        $placed = 0;
        $missing = [];

        DB::transaction(function () use ($data, $institutionId, $userId, $now, $classIds, $classNames, $yearIds, $semesterIds, &$placed, &$missing) {
            foreach ($data['students'] as $s) {
                $studentId = DB::table('std_students')
                    ->where('school_institution_id', $institutionId)
                    ->where('nik', $s['nik'])
                    ->value('id');

                if (!$studentId) {
                    $missing[] = $s['name'];
                    continue;
                }

                $classId = $classIds[$s['class_code']] ?? null;
                $yearId  = $yearIds[$s['academic_year_code']] ?? null;
                $semId   = $semesterIds[$s['semester_name']] ?? null;

                DB::table('std_student_classrooms')->updateOrInsert(
                    [
                        'student_id'       => $studentId,
                        'academic_year_id' => $yearId,
                        'semester_id'      => $semId,
                    ],
                    [
                        'class_id'              => $classId,
                        'school_institution_id' => $institutionId,
                        'created_by'            => $userId,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]
                );

                DB::table('std_student_enrollments')->updateOrInsert(
                    [
                        'student_id'       => $studentId,
                        'academic_year_id' => $yearId,
                    ],
                    [
                        'school_institution_id' => $institutionId,
                        'class_id'              => $classId,
                        'nipd'                  => $s['nipd'],
                        // 'rombel'                => $classNames[$s['class_code']] ?? null,
                        'is_current'            => true,
                        'status'                => 'Aktif',
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]
                );

                $placed++;
            }
        });

        $this->command?->info("Siswa ditempatkan di kelas: {$placed}");

        if ($missing) {
            $this->command?->warn('Siswa tidak ditemukan (jalankan StudentSeeder dulu): ' . implode(', ', $missing));
        }
    }
}
