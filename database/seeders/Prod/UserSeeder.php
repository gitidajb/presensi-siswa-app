<?php

namespace Database\Seeders\Prod;

use App\Models\Sys\SchoolInstitution;
use App\Models\Sys\Role;
use App\Models\Core\Role as CoreRole;
use App\Models\Edu\ClassModel;
use App\Models\Edu\Personnel;
use App\Models\Std\StdClass;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\SchoolLevel;
use App\Models\Sys\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // SCHOOL LEVELS
        $levels = [
            ['code' => 'MI', 'name' => 'Madrasah Ibtidaiyah'],
            ['code' => 'SD', 'name' => 'Sekolah Dasar'],
            ['code' => 'MTS', 'name' => 'Madrasah Tsanawiyah'],
            ['code' => 'SMP', 'name' => 'Menengah Pertama'],
            ['code' => 'MA', 'name' => 'Madrasah Aliyah'],
            ['code' => 'SMA', 'name' => 'Menengah Atas'],
            ['code' => 'SMK', 'name' => 'Menengah Kejuruan'],
            ['code' => 'PT', 'name' => 'Perguruan Tinggi'],
        ];

        foreach ($levels as $level) {
            SchoolLevel::updateOrCreate(
                ['code' => $level['code']],
                [
                    'name' => $level['name'],
                    'created_by' => 1,
                    'updated_by' => 1,
                ]
            );
        }

        // Academic Year
        $years = [
            ['code' => '2526', 'name' => '2025/2026'],
            ['code' => '2627', 'name' => '2026/2027'],
            ['code' => '2728', 'name' => '2027/2028'],
            ['code' => '2829', 'name' => '2028/2029'],
            ['code' => '2930', 'name' => '2029/2030'],
        ];

        foreach ($years as $year) {
            AcademicYear::updateOrCreate(
                ['code' => $year['code']],
                [
                    'name' => $year['name'],
                    'status'    => (($year['code'] == '2627') ? 'active' : 'inactive'),
                    'created_by' => 1,
                    'updated_by' => 1,
                ]
            );
        }

        // Semester
        $semesters = [
            ['code' => 'GANJIL', 'name' => 'GANJIL'],
            ['code' => 'GENAP', 'name' => 'GENAP'],
        ];

        foreach ($semesters as $semester) {
            Semester::updateOrCreate(
                ['code' => $semester['code']],
                [
                    'name' => $semester['name'],
                    'status'    => (($semester['code'] == 'GANJIL') ? 'active' : 'inactive'),
                    'created_by' => 1,
                    'updated_by' => 1,
                ]
            );
        }

        // SCHOOL INSTITUTIONS
        $institutions = [
            [
                'id' => 1,
                'name' => 'SMK MEMBAUL ULUM BATA BATA',
                'slogan' => 'BERAKHLAK . QURANI . SMART',
                'school_level_id' => 7,
                'principal_name' => 'Some One',
                'logo' => 'institutions/logo/logo.png',
                'phone_number' => '+6285130368951',
                'email' => 'ahmadjanuarbudiono@gmail.com',
            ],
        ];

        foreach ($institutions as $data) {
            SchoolInstitution::updateOrCreate(
                ['id' => $data['id']],
                $data
            );
        }

        // CORE ROLES
        $codeRoles = [
            ['code' => 'ADM', 'name' => 'Administrator'],
            ['code' => 'KSK', 'name' => 'Kepala Sekolah'],
            ['code' => 'WKU', 'name' => 'Wakasek Kurikulum'],
            ['code' => 'WKS', 'name' => 'Wakasek Sarpras'],
            ['code' => 'WKK', 'name' => 'Wakasek Kesiswaan'],
            ['code' => 'HMS', 'name' => 'Hubungan Masyarakat (Humas)'],
            ['code' => 'TCH', 'name' => 'Pengajar'],
            ['code' => 'BK',  'name' => 'Bimbingan Konseling'],
            ['code' => 'TU',  'name' => 'Tata Usaha'],
            ['code' => 'KEU', 'name' => 'Bendahara'],
            ['code' => 'LIB', 'name' => 'Perpustakaan'],
            ['code' => 'LAB', 'name' => 'Laboratorium'],
            ['code' => 'SAR', 'name' => 'Sarana & Prasarana'],
            ['code' => 'SEC', 'name' => 'Keamanan'],
            ['code' => 'CLS', 'name' => 'Kebersihan'],
        ];

        foreach (SchoolInstitution::all() as $key => $ins) {
            foreach ($codeRoles as $role) {
                DB::table('core_roles')->updateOrInsert(
                    [
                        'code' => $role['code'],
                        'school_institution_id' => $ins->id,
                    ],
                    [
                        'name' => $role['name'],
                        'created_by' => 1,
                        'updated_by' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        $data          = json_decode(file_get_contents(database_path('seeders/Prod/datajson.json')), true);
        $institutionId = DB::table('sys_school_institutions')->where('name', 'SMK MEMBAUL ULUM BATA BATA')->value('id');

        foreach ($data['classes'] as $class) {
            DB::table('std_classes')->updateOrInsert(
                ['school_institution_id' => $institutionId, 'code' => $class['code']],
                [
                    'sort_order' => $class['sort'],
                    'name'       => $class['name'],
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // SYS ROLES
        $roles = [
            [
                'id' => 1,
                'school_institution_id' => 1,
                'name' => 'Administrator',
                'is_main' => true,
            ],
            [
                'id' => 2,
                'school_institution_id' => 1,
                'name' => 'Guru',
            ],
        ];

        foreach ($roles as $data) {
            Role::updateOrCreate(
                ['id' => $data['id']],
                $data
            );
        }

        // USERS
        
        $users = [
            [
                'username' => 'admin',
                'email' => 'admin@localhost',
                'password' => bcrypt('password'),
                'role_id'   => 1,
                'school_institution_id' => 1,
                'personnel_id' => null,
                'status' => 'active',
            ],
            [
                'username' => 'guru1',
                'email' => 'guru1@localhost',
                'password' => bcrypt('password'),
                'role_id'   => 2,
                'school_institution_id' => 1,
                'personnel_id' => null,
                'status' => 'active',
            ],
            [
                'username' => 'guru2',
                'email' => 'guru2@localhost',
                'password' => bcrypt('password'),
                'role_id'   => 2,
                'school_institution_id' => 1,
                'personnel_id' => null,
                'status' => 'active',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );
        }

        // COPY FILE AVATAR DAN LOGO
        $avatar = public_path('avatar/user.png');
        if (file_exists($avatar)) {
            Storage::disk('public')->put('avatar/user.png', file_get_contents($avatar));
        }

        $qr_code = public_path('avatar/qr_code.png');
        if (file_exists($qr_code)) {
            Storage::disk('public')->put('default/qr_code.png', file_get_contents($qr_code));
        }

        $barcode = public_path('avatar/barcode.png');
        if (file_exists($barcode)) {
            Storage::disk('public')->put('default/barcode.png', file_get_contents($barcode));
        }

        $logo = public_path('logo/logo.png');
        if (file_exists($logo)) {
            Storage::disk('public')->put('institutions/logo/logo.png', file_get_contents($logo));
        }
    }
}
