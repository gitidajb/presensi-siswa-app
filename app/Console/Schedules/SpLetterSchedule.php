<?php

namespace App\Console\Schedules;

use App\Jobs\Edu\GenerateStudentSpLetterJob;
use Illuminate\Support\Facades\Schedule;

class SpLetterSchedule
{
    public static function register(): void
    {
        // Draf SP: setelah absen keluar ditutup (lihat StudentSpLetterRunServices::GENERATE_AFTER),
        // siswa yang poin pelanggarannya (semester aktif) mencapai level SP dibuatkan draf surat.
        // Dipicu tiap menit seperti job Alpa; gerbang waktu & penanda "sekali per hari" ada di service.
        // Surat SP berstatus revoked (dicabut) tidak dihitung sebagai "sudah ada" (lihat
        // StudentSpLetterServices::generateDraft): bila poin siswa masih memenuhi level SP, draf penggantinya
        // dibuat pada run berikutnya. Surat draft / published / acknowledged (dan draf yang terhapus) tetap dihitung.
        Schedule::job(new GenerateStudentSpLetterJob)
            ->everyMinute()
            ->withoutOverlapping()
            ->name('sp-letter:generate')
            ->description('Draf surat peringatan otomatis');
    }
}