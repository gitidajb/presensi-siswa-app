<?php

namespace App\Support;

use App\Models\Std\Student;

/**
 * Data identitas akademik siswa (kelas, wali kelas, jurusan, asrama) yang dibekukan ke snapshot
 * berita acara konseling dan surat peringatan. Satu sumber supaya kedua dokumen selalu konsisten.
 */
class StudentSnapshotIdentity
{
    /** Relasi yang dibutuhkan build(); dipakai pemanggil untuk loadMissing(). */
    public const RELATIONS = [
        'classRoomLatest.class.homeroomTeacher',
        'class.homeroomTeacher',
        'jurusan',
    ];

    /**
     * @return array{
     *   class: ?string, program: ?string, homeroom_teacher: ?string,
     *   major: ?string, major_code: ?string, dormitory: ?string, boarding: ?array
     * }
     */
    public static function build(?Student $student): array
    {
        if (!$student) {
            return [
                'class' => null, 'program' => null, 'homeroom_teacher' => null,
                'major' => null, 'major_code' => null, 'dormitory' => null, 'boarding' => null,
            ];
        }

        $student->loadMissing(self::RELATIONS);

        // Kelas = riwayat kelas terakhir (std_student_classrooms); cadangan: kelas lama di data siswa
        $class = $student->classRoomLatest?->class ?? $student->class;
        $kelas = $class?->name ?? $student->current_classroom;

        // Singkatan program dari nama kelas: "XII TKR 1" => "TKR" (tetap disimpan demi kompatibilitas)
        $program = $kelas ? trim(preg_replace(['/^(XII|XI|X)\s+/i', '/\s+\d+$/'], '', $kelas)) : null;

        $jurusan = $student->jurusan;

        // Asrama aktif saat ini (std_student_boardings berstatus Aktif); cadangan: isian "Tinggal Bersama"
        $stay = $student->boardings()->active()->with('boarding')->first();
        $boarding = $stay?->boarding ? [
            'id'   => $stay->boarding->id,
            'code' => $stay->boarding->code,
            'name' => $stay->boarding->name,
            'type' => $stay->boarding->type,
            'room' => $stay->room,
        ] : null;

        $dormitory = $boarding
            ? trim($boarding['name'] . ($boarding['room'] ? ' / Kamar ' . $boarding['room'] : ''))
            : ($student->living_arrangement ?: null);

        return [
            'class'            => $kelas,
            'program'          => $program ?: null,
            'homeroom_teacher' => $class?->homeroomTeacher?->name,
            'major'            => $jurusan?->name,
            'major_code'       => $jurusan?->code,
            'dormitory'        => $dormitory,
            'boarding'         => $boarding,
        ];
    }

    /**
     * Nilai konfigurasi aplikasi. getConfig() mengembalikan false (bukan null) bila barisnya tidak ada,
     * jadi "getConfig(...) ?? default" tidak pernah memakai default. Di sini false/kosong dianggap tidak ada.
     */
    public static function config(string $name, ?string $default = null): ?string
    {
        $value = getConfig($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }

    /**
     * Penandatangan yang dibekukan ke snapshot: Waka Kesiswaan, BK, Kepala Sekolah (dari konfigurasi),
     * serta Wali Kelas dan Orang Tua/Wali Siswa (dari data siswa).
     */
    public static function signatories(array $identity, ?string $parentName, ?string $counselor = null): array
    {
        return [
            'student_affairs'  => self::config('student_affairs', 'M. HASANUDIN MAULIDI, M.Pd.'),
            'counselor'        => $counselor ?: self::config('counselor', 'ABD. SYUKKUR, SE.'),
            'principal'        => self::config('app_kepsek'),
            'homeroom_teacher' => $identity['homeroom_teacher'] ?? null,
            'parent'           => $parentName,
        ];
    }
}