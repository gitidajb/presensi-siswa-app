<?php

namespace Database\Seeders\Prod;

use App\Models\Ppdb\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi key bawaan pengaturan umum PPDB (tidak menimpa nilai yang sudah ada).
 * Jalankan: php artisan db:seed --class=PpdbSettingSeeder
 */
class PpdbSettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $jurusans = [
            [
                'name'                  => 'Layanan Penunjang Keperawatan dan Caregiving',
                'code'                  => 'LPKC',
                'description'           => 'Konsentrasi keahlian di bidang kesehatan yang mempelajari dasar-dasar keperawatan, pendampingan pasien, dan perawatan lansia (caregiver).',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Teknik Audio Video',
                'code'                  => 'TAV',
                'description'           => 'Konsentrasi keahlian elektronika yang berfokus pada instalasi, perawatan, dan perbaikan perangkat sistem audio serta video.',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Teknik Kendaraan Ringan',
                'code'                  => 'TKR',
                'description'           => 'Konsentrasi keahlian otomotif yang mempelajari perawatan, perbaikan, dan diagnosis mesin serta kelistrikan mobil.',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Teknik Sepeda Motor',
                'code'                  => 'TSM',
                'description'           => 'Konsentrasi keahlian otomotif yang berfokus pada perakitan, perawatan, dan perbaikan sepeda motor.',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ]
        ];


        $documents = [
            [
                'name'                  => 'Kartu Keluarga (KK)',
                'description'           => 'Scan atau foto asli Kartu Keluarga yang masih berlaku dan terbaca jelas.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 2048,
                'sort_order'            => 1,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Akta Kelahiran',
                'description'           => 'Scan atau foto asli Akta Kelahiran calon peserta didik.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 2048,
                'sort_order'            => 2,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Ijazah / Surat Keterangan Lulus (SKL)',
                'description'           => 'Scan Ijazah SMP/MTs sederajat atau Surat Keterangan Lulus resmi dari sekolah asal.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 3072,
                'sort_order'            => 3,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Pas Foto Berwarna (3x4)',
                'description'           => 'Pas foto terbaru ukuran 3x4 dengan latar belakang merah atau biru.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['jpg', 'jpeg', 'png']),
                'max_size_kb'           => 1024,
                'sort_order'            => 4,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Rapor SMP/MTs (Semester 1 - 5)',
                'description'           => 'Scan nilai rapor semester 1 sampai 5 yang telah dilegalisir dalam satu file PDF.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['pdf']),
                'max_size_kb'           => 5120,
                'sort_order'            => 5,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'KTP Orang Tua / Wali',
                'description'           => 'Scan atau foto KTP ayah, ibu, atau wali murid yang bertanggung jawab.',
                'is_required'           => true,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 2048,
                'sort_order'            => 6,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Surat Keterangan Sehat & Tidak Buta Warna',
                'description'           => 'Surat keterangan sehat dari puskesmas atau dokter, khusus pendaftar jurusan teknik/kesehatan.',
                'is_required'           => false,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 2048,
                'sort_order'            => 7,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Kartu KIP / PKH / KKS',
                'description'           => 'Unggah jika memiliki Kartu Indonesia Pintar (KIP), Program Keluarga Harapan (PKH), atau Kartu Keluarga Sejahtera (KKS).',
                'is_required'           => false,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 2048,
                'sort_order'            => 8,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Sertifikat / Piagam Prestasi',
                'description'           => 'Sertifikat kejuaraan akademik maupun non-akademik tingkat kabupaten/kota hingga nasional (jika ada).',
                'is_required'           => false,
                'allowed_extensions'    => json_encode(['pdf', 'jpg', 'jpeg', 'png']),
                'max_size_kb'           => 3072,
                'sort_order'            => 9,
                'is_active'             => true,
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
        ];

        $schedules = [
            [
                'name'                  => 'Gelombang Inden / Prestasi (TA 2027/2028)',
                'start_date'            => '2026-10-01',
                'end_date'              => '2026-10-31',
                'quota'                 => 50,
                'status'                => 'closed',
                'description'           => 'Jalur pendaftaran awal khusus siswa berprestasi akademik maupun non-akademik dengan potongan biaya pendaftaran.',
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Gelombang 1 - Reguler (TA 2027/2028)',
                'start_date'            => '2026-11-01',
                'end_date'              => '2027-01-31',
                'quota'                 => 120,
                'status'                => 'open',
                'description'           => 'Pendaftaran peserta didik baru gelombang pertama untuk seluruh konsentrasi keahlian (LPKC, TAV, TKR, TSM).',
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Gelombang 2 - Reguler (TA 2027/2028)',
                'start_date'            => '2027-02-01',
                'end_date'              => '2027-04-30',
                'quota'                 => 100,
                'status'                => 'draft',
                'description'           => 'Pendaftaran peserta didik baru gelombang kedua untuk pemenuhan kuota masing-masing jurusan.',
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
            [
                'name'                  => 'Gelombang 3 - Tambahan (TA 2027/2028)',
                'start_date'            => '2027-05-01',
                'end_date'              => '2027-06-30',
                'quota'                 => 50,
                'status'                => 'draft',
                'description'           => 'Gelombang pendaftaran terakhir menjelang masa pengenalan lingkungan sekolah (MPLS) apabila kuota masih tersedia.',
                'created_by'            => null,
                'updated_by'            => null,
                'deleted_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
                'deleted_at'            => null,
            ],
        ];

        

        foreach (DB::table('sys_school_institutions')->pluck('id') as $institutionId) {

            foreach ($schedules as $schedule) {
                $schedule['school_institution_id'] = $institutionId;
                DB::table('ppdb_registration_schedules')->updateOrInsert(
                    [
                        'school_institution_id' => $schedule['school_institution_id'],
                        'name'                  => $schedule['name'],
                    ],
                    $schedule
                );
            }
            foreach ($documents as $document) {
                $document['school_institution_id'] = $institutionId;
                DB::table('ppdb_registration_documents')->updateOrInsert(
                    [
                        'school_institution_id' => $document['school_institution_id'],
                        'name'                  => $document['name'],
                    ],
                    $document
                );
            }
            
            foreach ($jurusans as $jurusan) {
                $jurusan['school_institution_id'] = $institutionId;

                DB::table('sys_majors')->updateOrInsert(
                    [
                        'school_institution_id' => $jurusan['school_institution_id'],
                        'name'          => $jurusan['name'],
                    ],
                    $jurusan
                );
            }
            foreach (Setting::DEFAULTS as $key => $value) {
                DB::table('ppdb_settings')->insertOrIgnore([
                    'school_institution_id' => $institutionId,
                    'key' => $key,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
