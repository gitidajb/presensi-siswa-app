<?php

namespace App\Jobs\Edu;

use App\Services\Edu\StudentSpLetterRunServices;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Mendeteksi siswa yang poin pelanggarannya di semester aktif sudah mencapai level Surat Peringatan,
 * lalu membuat draf SP (belum bernomor; diterbitkan manual). Sumber ke-2 setelah modul pelanggaran siswa.
 *
 * Dijadwalkan setiap menit (lihat App\Console\Schedules\SpLetterSchedule) dan baru benar-benar bekerja
 * setelah absen keluar ditutup, sekali per hari (aturan: StudentSpLetterRunServices::GENERATE_AFTER).
 */
class GenerateStudentSpLetterJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public int $uniqueFor = 300;

    public function handle(StudentSpLetterRunServices $service): void
    {
        $service->runGenerate();
    }

    public function failed(\Throwable $e): void
    {
        Log::error('GenerateStudentSpLetterJob gagal', ['message' => $e->getMessage()]);
    }
}