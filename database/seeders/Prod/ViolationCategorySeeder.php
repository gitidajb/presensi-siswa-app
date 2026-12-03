<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ViolationCategorySeeder extends Seeder
{
    /**
     * Format: 'KODE_SEVERITY' => [
     *     'name'  => 'Nama Tingkat',
     *     'items' => [ [kode, nama, poin], ... ]
     * ]
     */
    protected array $categories = [
        'RINGAN' => [
            'name'  => 'Ringan',
            'items' => [
                ['RG 1', 'Makan minum pada saat berlangsungnya pelajaran', 10],
                ['RG 2', 'Membuang sampah tidak pada tempatnya', 10],
                ['RG 3', 'Membawa benda yang tidak ada kaitannya dengan alat-alat pelajaran', 10],
                ['RG 4', 'Mengucapkan kata-kata tidak senonoh ke teman', 30],
                ['RG 5', 'Terlambat masuk sekolah kurang dari 10 menit', 5],
                ['RG 6', 'Terlambat masuk pada saat pergantian jam pelajaran', 5],
                ['RG 7', 'Tidak melaksanakan piket dengan baik', 5],
                ['RG 8', 'Tidak hadir kegiatan ekstrakurikuler tanpa keterangan', 5],
                ['RG 9', 'Terlambat masuk sekolah lebih dari 10 menit', 10],
                ['RG 10', 'Pakaian seragam atribut tidak lengkap', 10],
                ['RG 11', 'Pakaian seragam tidak sesuai dengan ajaran Islam', 15],
                ['RG 12', 'Sepatu tidak sesuai dengan ketentuan (minimal 90% hitam)', 15],
                ['RG 13', 'Tidak memakai kaos kaki sesuai ketentuan', 15],
                ['RG 14', 'Peserta didik putra rambut melebihi telinga atau krah baju', 15],
                ['RG 15', 'Rambut acak-acakan dengan sengaja', 15],
                ['RG 16', 'Memakai jaket di dalam lingkungan sekolah', 20],
            ],
        ],
        'SEDANG' => [
            'name'  => 'Sedang',
            'items' => [
                ['SD 1', 'Mengotori / mencoret bangunan / benda lain di lingkungan sekolah', 10],
                ['SD 2', 'Melindungi teman yang melakukan pelanggaran', 10],
                ['SD 3', 'Tidak membawa buku sesuai jadwal pelajaran', 10],
                ['SD 4', 'Tidak membawa buku kepribadian', 10],
                ['SD 5', 'Mengerjakan PR mata pelajaran lain di waktu pelajaran sedang berlangsung', 15],
                ['SD 6', 'Berada di luar kelas saat pelajaran berlangsung tanpa ijin', 15],
                ['SD 7', 'Curang dalam ulangan', 20],
                ['SD 8', 'Keluar sekolah saat pelajaran berlangsung tanpa ijin', 20],
                ['SD 9', 'Tidak mengikuti kegiatan keagamaan', 20],
                ['SD 10', 'Merokok di lingkungan sekolah', 30],
                ['SD 11', 'Bertengkar sesama teman', 75],
                ['SD 12', 'Tidak mengerjakan tugas yang diberikan oleh guru', 15],
                ['SD 13', 'Berada di kantin pada jam pelajaran', 15],
                ['SD 14', 'Tidak mengikuti upacara/apel pagi', 15],
                ['SD 15', 'Tidak ikut ekstrakurikuler wajib (prakom)', 15],
                ['SD 16', 'Memberi alasan palsu / surat ijin palsu', 25],
                ['SD 17', 'Meletakkan motor tidak pada tempatnya', 20],
                ['SD 18', 'Memakai perhiasan / aksesoris dan make up yang berlebihan', 20],
                ['SD 19', 'Rambut diwarna', 30],
                ['SD 20', 'Pakaian tidak sesuai ketentuan sekolah', 30],
                ['SD 21', 'Tidak memakai pakaian seragam', 50],
                ['SD 22', 'Tidak ikut sholat berjamaah', 50],
            ],
        ],
        'BERAT' => [
            'name'  => 'Berat',
            'items' => [
                ['BR 1', 'Menerobos / melompat pagar dan jendela', 15],
                ['BR 2', 'Dengan sengaja merusak atau menghilangkan benda milik sekolah', 20],
                ['BR 3', 'Berkelahi dengan sekolah lain', 100],
                ['BR 4', 'Pelecehan terhadap guru dan karyawan', 100],
                ['BR 5', 'Mencuri benda milik sekolah atau lainnya', 100],
                ['BR 6', 'Memaksakan kehendak kepada orang lain / menarget', 100],
                ['BR 7', 'Melakukan judi atau sejenisnya', 100],
                ['BR 8', 'Membawa, meminjamkan, dan memperjual belikan media pornografi', 100],
                ['BR 9', 'Berbuat asusila', 100],
                ['BR 10', 'Membawa senjata tajam yang tidak ada hubungannya dengan pelajaran', 100],
                ['BR 11', 'Memalsu tanda tangan', 100],
                ['BR 12', 'Mengancam / melawan guru, karyawan dan kepala sekolah', 150],
                ['BR 13', 'Tidak mengikuti proses belajar mengajar tanpa ijin / membolos (ALPA)', 25],
            ],
        ],
        'SANGAT BERAT' => [
            'name'  => 'Sangat Berat',
            'items' => [
                ['SBR 1', 'Melakukan hubungan seks di lingkungan sekolah maupun di luar sekolah', 200],
                ['SBR 2', 'Membawa / memakai obat terlarang (NARKOBA), minum-minuman keras baik didalam maupun diluar sekolah', 300],
                ['SBR 3', 'Berurusan dengan pihak yang berwajib karena tindakan kejahatan berat', 300],
                ['SBR 4', 'Hamil / menghamili', 300],
            ],
        ],
    ];

    public function run(): void
    {
        $schools = DB::table('sys_school_institutions')->whereNull('deleted_at')->pluck('id');
        if ($schools->isEmpty()) {
            $this->command?->warn('Tidak ada data sys_school_institutions, seeder dilewati.');
            return;
        }

        $now = now();
        foreach ($schools as $schoolId) {
            foreach ($this->categories as $severityCode => $group) {
                // 1. Insert / Update ke tabel edu_violation_severities
                DB::table('edu_violation_severities')->updateOrInsert(
                    [
                        'school_institution_id' => $schoolId,
                        'code'                  => $severityCode,
                    ],
                    [
                        'name'        => $group['name'],
                        'description' => null,
                        'is_active'   => true,
                        'deleted_at'  => null,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]
                );

                // Ambil ID dari severity yang baru disimpan/diupdate
                $severityId = DB::table('edu_violation_severities')
                    ->where('school_institution_id', $schoolId)
                    ->where('code', $severityCode)
                    ->value('id');

                // 2. Insert / Update item ke tabel edu_violation_categories
                foreach ($group['items'] as [$code, $name, $point]) {
                    DB::table('edu_violation_categories')->updateOrInsert(
                        [
                            'school_institution_id' => $schoolId,
                            'code'                  => $code,
                        ],
                        [
                            'violation_severity_id' => $severityId,
                            'name'                  => $name,
                            'description'           => null,
                            'points'                => $point,
                            'is_active'             => true,
                            'deleted_at'            => null,
                            'created_at'            => $now,
                            'updated_at'            => $now,
                        ]
                    );
                }
            }
        }

        $this->command?->info('ViolationCategorySeeder selesai (' . $schools->count() . ' lembaga).');
    }
}
