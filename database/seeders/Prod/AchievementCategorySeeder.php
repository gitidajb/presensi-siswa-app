<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AchievementCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */

    public function run(): void
    {
        $schools = DB::table('sys_school_institutions')
            ->whereNull('deleted_at')
            ->pluck('id');

        if ($schools->isEmpty()) {
            $this->command?->warn('Tidak ada data lembaga sekolah.');
            return;
        }

        DB::transaction(function () use ($schools) {
            foreach ($schools as $schoolId) {
                foreach ($this->categories as $severityCode => $categories) {

                    // 1. Lakukan update atau insert terlebih dahulu
                    DB::table('edu_achievement_severities')->updateOrInsert(
                        [
                            'school_institution_id' => $schoolId,
                            'code'                  => $severityCode,
                        ],
                        [
                            'name'                  => $severityCode,
                            'description'           => null,
                            'is_active'             => true,
                            'deleted_at'            => null,
                        ]
                    );

                    // 2. Ambil ID severity yang baru saja diproses
                    $severityId = DB::table('edu_achievement_severities')
                        ->where('school_institution_id', $schoolId)
                        ->where('code', $severityCode)
                        ->value('id');

                    foreach ($categories as $category) {
                        DB::table('edu_achievement_categories')->updateOrInsert(
                            [
                                'school_institution_id'   => $schoolId,
                                'code'                    => $category['code'],
                            ],
                            [
                                'achievement_severity_id' => $severityId, // Gunakan variabel $severityId
                                'name'                    => $category['name'],
                                'description'             => null,
                                'points'                  => $category['point'],
                                'is_active'               => true,
                                'deleted_at'              => null,
                            ]
                        );
                    }
                }
            }
        });

        $this->command?->info(
            'AchievementCategorySeeder berhasil dijalankan untuk ' .
                $schools->count() . ' lembaga.'
        );
    }


    /**
     * Categories untuk prestasi siswa.
     *
     * @var array
     */
    protected $categories = [
        'ISTIMEWA' => [
            ['code' => 'I01', 'name' => 'Juara 1 tingkat sekolah', 'point' => 30],
            ['code' => 'I02', 'name' => 'Juara 1 tingkat kabupaten / kota', 'point' => 50],
            ['code' => 'I03', 'name' => 'Juara 1 tingkat provinsi', 'point' => 75],
            ['code' => 'I04', 'name' => 'Juara 1 tingkat nasional', 'point' => 100],
            ['code' => 'I05', 'name' => 'Juara 1 tingkat internasional', 'point' => 150],
        ],

        'SANGAT BAIK' => [
            ['code' => 'SB01', 'name' => 'Juara 2 tingkat sekolah', 'point' => 25],
            ['code' => 'SB02', 'name' => 'Juara 2 tingkat kabupaten / kota', 'point' => 40],
            ['code' => 'SB03', 'name' => 'Juara 2 tingkat provinsi', 'point' => 60],
            ['code' => 'SB04', 'name' => 'Juara 2 tingkat nasional', 'point' => 80],
            ['code' => 'SB05', 'name' => 'Juara 2 tingkat internasional', 'point' => 120],
        ],

        'BAIK' => [
            ['code' => 'B01', 'name' => 'Juara 3 tingkat sekolah', 'point' => 20],
            ['code' => 'B02', 'name' => 'Juara 3 tingkat kabupaten / kota', 'point' => 35],
            ['code' => 'B03', 'name' => 'Juara 3 tingkat provinsi', 'point' => 50],
            ['code' => 'B04', 'name' => 'Juara 3 tingkat nasional', 'point' => 70],
            ['code' => 'B05', 'name' => 'Juara 3 tingkat internasional', 'point' => 100],
        ],

        'APRESIASI' => [
            ['code' => 'A01', 'name' => 'Mengerjakan dan mengumpulkan tugas dengan baik', 'point' => 3],
            ['code' => 'A02', 'name' => 'Aktif bertanya dan menjawab dalam pembelajaran', 'point' => 3],
            ['code' => 'A03', 'name' => 'Membantu teman yang mengalami kesulitan belajar', 'point' => 5],
            ['code' => 'A04', 'name' => 'Menjaga kebersihan dan kerapian lingkungan sekolah', 'point' => 3],
            ['code' => 'A05', 'name' => 'Melaksanakan piket kelas dengan baik', 'point' => 3],
            ['code' => 'A06', 'name' => 'Datang lebih awal dan menunjukkan kedisiplinan', 'point' => 3],
            ['code' => 'A07', 'name' => 'Bersikap sopan dan santun kepada warga sekolah', 'point' => 3],
            ['code' => 'A08', 'name' => 'Aktif mengikuti kegiatan sekolah', 'point' => 5],
            ['code' => 'A09', 'name' => 'Menunjukkan inisiatif dan tanggung jawab', 'point' => 5],
            ['code' => 'A10', 'name' => 'Menjadi teladan dalam perilaku positif', 'point' => 10],
            ['code' => 'A11', 'name' => 'Melaksanakan tugas tambahan dari guru dengan baik', 'point' => 5],
            ['code' => 'A12', 'name' => 'Menunjukkan sikap jujur dan dapat dipercaya', 'point' => 5],
            ['code' => 'A13', 'name' => 'Menolong guru atau warga sekolah', 'point' => 5],
            ['code' => 'A14', 'name' => 'Menunjukkan peningkatan sikap dan perilaku positif', 'point' => 5],
            ['code' => 'A15', 'name' => 'Menjaga fasilitas dan sarana prasarana sekolah', 'point' => 5],
        ],

        'KONTRIBUSI' => [
            ['code' => 'K01', 'name' => 'Aktif dalam kegiatan OSIS / organisasi sekolah', 'point' => 10],
            ['code' => 'K02', 'name' => 'Menjadi ketua pelaksana kegiatan sekolah', 'point' => 20],
            ['code' => 'K03', 'name' => 'Menjadi petugas upacara dengan baik', 'point' => 5],
            ['code' => 'K04', 'name' => 'Menjadi tutor sebaya / membantu teman belajar', 'point' => 10],
            ['code' => 'K05', 'name' => 'Memberikan kontribusi positif bagi sekolah', 'point' => 15],
        ],
    ];
}
