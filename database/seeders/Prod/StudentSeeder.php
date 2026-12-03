<?php

namespace Database\Seeders\Prod;

use App\Services\Std\StudentServices;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Siswa + tabel turunannya, dari datajson.json (352 siswa).
 *
 * Aman dijalankan ulang: siswa yang sudah ada (cocok lewat NIK di lembaga yang sama) dilewati,
 * jadi data turunan tidak terduplikasi.
 *
 * Disesuaikan dengan skema PostgreSQL: kolom `dusun` pada std_student_addresses kini bernama `hamlet`
 * (key `dusun` di datajson.json tetap diterima dan dipetakan otomatis).
 */
class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $data          = json_decode(file_get_contents(database_path('seeders/Prod/datajson.json')), true);
        $institutionId = DB::table('sys_school_institutions')->where('name', 'SMK MEMBAUL ULUM BATA BATA')->value('id');
        $now           = now();

        DB::transaction(function () use ($data, $institutionId, $now) {
            // 1. Sekolah asal (std_schools), unik per nama yang sudah dinormalisasi.
            $schoolIds = [];
            foreach ($data['schools'] as $school) {
                $existing = DB::table('std_schools')->where('name', $school['name'])->value('id');

                $schoolIds[$school['key']] = $existing ?: DB::table('std_schools')->insertGetId([
                    'name'            => $school['name'],
                    'address'         => $school['address'],
                    'notes'           => $school['region'],
                    'education_level' => $school['education_level'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }

            // 2. Siswa.
            $created = 0;
            $skipped = 0;

            foreach ($data['students'] as $s) {
                $exists = DB::table('std_students')
                    ->where('school_institution_id', $institutionId)
                    ->where('nik', $s['nik'])
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $studentId = DB::table('std_students')->insertGetId([
                    'school_institution_id'     => $institutionId,
                    // 'major_id'                  => $institutionId,
                    'name'                      => $s['name'],
                    'gender'                    => $s['gender'] == 'L' ? 'male' : 'female',
                    'nisn'                      => $s['nisn'],
                    'nik'                       => $s['nik'],
                    'nipd'                      => $s['nipd'],
                    'birth_place'               => $s['birth_place'],
                    'birth_date'                => $s['birth_date'],
                    'religion'                  => $s['religion'],
                    'special_needs'             => $s['special_needs'],
                    'birth_certificate_number'  => $s['birth_certificate_number'],
                    'family_card_number'        => $s['family_card_number'],
                    'birth_order'               => $s['birth_order'],
                    'siblings_count'            => $s['siblings_count'],
                    'siblings_description'      => $s['siblings_description'],
                    'status'                    => 'active',
                    'avatar'                    => 'avatar/user.png',
                    'notes'                     => null,

                ]);

                $this->children($studentId, $s, $institutionId, $schoolIds, $now);
                (new StudentServices)->createDefaultPersonCode($studentId, $institutionId);
                $created++;
            }

            $this->command?->info("Siswa baru: {$created}, dilewati (sudah ada): {$skipped}");
        });
    }

    private function children(int $studentId, array $s, int $institutionId, array $schoolIds, $now): void
    {
        $stamp = ['student_id' => $studentId, 'created_at' => $now, 'updated_at' => $now];

        foreach ($s['addresses'] as $address) {
            // Kolom lama `dusun` kini `hamlet`.
            if (array_key_exists('dusun', $address)) {
                $address['hamlet'] ??= $address['dusun'];
                unset($address['dusun']);
            }

            DB::table('std_student_addresses')->insert($address + $stamp);
        }

        foreach ($s['contacts'] as $contact) {
            DB::table('std_student_contacts')->insert($contact + $stamp);
        }

        foreach ($s['parents'] as $parent) {
            DB::table('std_student_parents')->insert($parent + $stamp);
        }

        if ($s['education']) {
            $e = $s['education'];
            DB::table('std_student_educations')->insert([
                'school_id'       => $e['school_key'] ? ($schoolIds[$e['school_key']] ?? null) : null,
                'school_name'     => $e['school_name'],
                'school_address'  => $e['school_address'],
                'education_level' => $e['education_level'],
                'graduation_year' => $e['graduation_year'],
            ] + $stamp);
        }

        if ($s['measurement']) {
            DB::table('std_student_measurements')->insert($s['measurement'] + $stamp);
        }

        if ($s['transportation'] || $s['living_arrangement'] || $s['distance_to_school_km'] || $s['travel_time']) {
            DB::table('std_student_transportations')->insert([
                'living_arrangement'    => $s['living_arrangement'],
                'transportation'        => $s['transportation'],
                'distance_to_school_km' => $s['distance_to_school_km'],
                'travel_time'           => $s['travel_time'],
            ] + $stamp);
        }

        if ($s['assistance']) {
            DB::table('std_student_assistances')->insert($s['assistance'] + $stamp);
        }

        if ($s['bank_account']) {
            DB::table('std_student_bank_accounts')->insert($s['bank_account'] + $stamp);
        }

        foreach ($s['documents'] as $document) {
            DB::table('std_student_documents')->insert($document + $stamp);
        }

        if ($s['registration']) {
            $registration= [
                'registration_number'   => $s['registration']['registration_number'],
                'registration_date'     => $s['registration']['registration_date'],
                'committee'             => $s['registration']['committee'],
                'first_major_choice'    => $s['registration']['major_choice_1'],
                'second_major_choice'   => $s['registration']['major_choice_2'],
            ];
            DB::table('std_student_registrations')->insert(
                $registration + $stamp + ['school_institution_id' => $institutionId]
            );
        }
    }
}