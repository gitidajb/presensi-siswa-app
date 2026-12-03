<?php

namespace App\Console\Commands;

use App\Jobs\Edu\GenerateStudentSpLetterJob;
use App\Services\Edu\StudentSpLetterRunServices;
use Illuminate\Console\Command;

class GenerateStudentSpLetters extends Command
{
    protected $signature = 'sp-letter:generate
                            {--queue : Kirim ke antrean (queue) alih-alih dijalankan langsung}
                            {--force : Abaikan gerbang waktu (setelah absen keluar ditutup) dan penanda harian}';

    protected $description = 'Buat draf surat peringatan untuk siswa yang poin pelanggarannya (semester aktif) mencapai level SP (scheduler menjalankannya via queue tiap menit, hanya setelah absen keluar ditutup)';

    public function handle(StudentSpLetterRunServices $service): int
    {
        if ($this->option('queue')) {
            GenerateStudentSpLetterJob::dispatch();
            $this->info('Job dikirim ke antrean. Pastikan "php artisan queue:work" berjalan.');

            return self::SUCCESS;
        }

        $summary = $service->runGenerate(null, (bool) $this->option('force'));

        $this->table(
            ['Status', 'Fase', 'Pemicu', 'Draf Dibuat'],
            [[$summary['status'], $summary['phase'] ?? '-', $summary['trigger'], $summary['created']]]
        );

        return self::SUCCESS;
    }
}