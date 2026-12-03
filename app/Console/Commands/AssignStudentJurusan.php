<?php

namespace App\Console\Commands;

use App\Models\Ppdb\Jurusan;
use App\Models\Std\Student;
use App\Models\Std\StudentClassroom;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AssignStudentJurusan extends Command
{
    protected $signature = 'student:assign-jurusan
                            {--dry-run : Hanya tampilkan hasil pemetaan, tidak mengubah data}
                            {--overwrite : Timpa juga siswa yang sudah punya jurusan (default: hanya yang masih kosong)}
                            {--institution= : Batasi ke satu lembaga (school_institution_id)}
                            {--map=* : Pemetaan manual PROGRAM=KODE_JURUSAN, mis. --map=TKRO=TKR (bisa diulang)}
                            {--force : Langsung jalankan tanpa konfirmasi}';

    protected $description = 'Isi jurusan (sys_majors) semua siswa berdasarkan kelas saat ini (std_student_classrooms). Contoh: "X TSM 1" dan "X TSM 2" -> kode jurusan TSM';

    /** Awalan tingkat kelas yang dibuang untuk mendapatkan nama program/jurusan */
    private const LEVEL_PATTERN = '/^(XII|XI|X|12|11|10)\s+/';

    public function handle(): int
    {
        $institutionId = $this->option('institution') ? (int) $this->option('institution') : null;
        $overwrite     = (bool) $this->option('overwrite');
        $dryRun        = (bool) $this->option('dry-run');

        $aliases = $this->parseAliases((array) $this->option('map'));
        if ($aliases === null) {
            return self::FAILURE;
        }

        // Jurusan per lembaga. Scope lembaga (berbasis session) dilepas karena command berjalan tanpa session;
        // scope soft delete tetap aktif sehingga jurusan yang sudah dihapus tidak dipakai.
        $jurusans = Jurusan::withoutGlobalScope('school_institution')
            ->when($institutionId, fn ($q) => $q->where('school_institution_id', $institutionId))
            ->get();

        if ($jurusans->isEmpty()) {
            $this->error('Belum ada data jurusan di sys_majors' . ($institutionId ? " untuk lembaga {$institutionId}." : '.'));

            return self::FAILURE;
        }

        $byCode = [];
        $byName = [];
        foreach ($jurusans as $j) {
            $byCode[$j->school_institution_id][mb_strtoupper(trim($j->code))] = $j;
            $byName[$j->school_institution_id][mb_strtoupper(trim($j->name))] = $j;
        }

        $assign    = [];   // major_id => [student_id, ...]
        $mapping   = [];   // "PROGRAM|major_id" => jumlah siswa
        $unmatched = [];   // program => ['count' => n, 'classes' => [nama kelas => true]]
        $total = $noClass = $same = 0;

        Student::query()
            ->select(['id', 'school_institution_id', 'major_id'])
            ->when($institutionId, fn ($q) => $q->where('school_institution_id', $institutionId))
            ->when(!$overwrite, fn ($q) => $q->whereNull('major_id'))
            ->chunkById(200, function ($students) use (&$assign, &$mapping, &$unmatched, &$total, &$noClass, &$same, $aliases, $byCode, $byName) {
                // Kelas saat ini = baris TERAKHIR std_student_classrooms milik siswa (id terbesar).
                // Scope lembaga (session) dilepas karena command tanpa session; kelas yang sudah dihapus tetap terbaca namanya.
                $classrooms = StudentClassroom::withoutGlobalScope('school_institution')
                    ->with(['class' => fn ($q) => $q->withoutGlobalScope('school_institution')->withTrashed()])
                    ->whereIn('student_id', $students->pluck('id'))
                    ->orderByDesc('id')
                    ->get()
                    ->unique('student_id')
                    ->keyBy('student_id');

                foreach ($students as $student) {
                    $total++;

                    $className = $classrooms->get($student->id)?->class?->name;
                    if (blank($className)) {
                        $noClass++;
                        continue;
                    }

                    $program = $this->programFromClass($className);
                    $jurusan = $this->resolveJurusan((int) $student->school_institution_id, $program, $className, $aliases, $byCode, $byName);

                    if (!$jurusan) {
                        $key = $program !== '' ? $program : mb_strtoupper(trim($className));
                        $unmatched[$key]['count'] = ($unmatched[$key]['count'] ?? 0) + 1;
                        $unmatched[$key]['classes'][$className] = true;
                        continue;
                    }

                    if ((int) $student->major_id === (int) $jurusan->id) {
                        $same++;
                        continue;
                    }

                    $assign[$jurusan->id][] = $student->id;
                    $mapKey = $program . '|' . $jurusan->id;
                    $mapping[$mapKey] = ($mapping[$mapKey] ?? 0) + 1;
                }
            });

        $this->report($mapping, $unmatched, $jurusans->keyBy('id'), $total, $noClass, $same, $overwrite);

        $toUpdate = array_sum(array_map('count', $assign));
        if ($toUpdate === 0) {
            $this->info('Tidak ada siswa yang perlu diperbarui.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("Dry run: {$toUpdate} siswa akan diperbarui. Tidak ada data yang diubah.");

            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm("Perbarui jurusan {$toUpdate} siswa?", true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        // query builder langsung: updated_at siswa tidak ikut berubah
        DB::transaction(function () use ($assign) {
            foreach ($assign as $jurusanId => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('std_students')->whereIn('id', $chunk)->update(['major_id' => $jurusanId]);
                }
            }
        });

        $this->info("Selesai: jurusan {$toUpdate} siswa diperbarui.");

        return self::SUCCESS;
    }

    /**
     * Nama program dari nama kelas: buang awalan tingkat (X / XI / XII) dan nomor rombel di belakang.
     * "X TSM 1" -> "TSM", "XI TKJ 2" -> "TKJ", "XII-RPL-3" -> "RPL"
     */
    private function programFromClass(string $className): string
    {
        $n = mb_strtoupper(trim($className));
        $n = preg_replace('/[\-_.\/]+/', ' ', $n);
        $n = preg_replace('/\s+/', ' ', $n);
        $n = preg_replace(self::LEVEL_PATTERN, '', $n);
        $n = preg_replace('/\s+\d+$/', '', $n);

        return trim($n);
    }

    /**
     * Cari jurusan untuk satu kelas (urutan): pemetaan manual -> kode jurusan -> nama jurusan
     * -> salah satu kata pada nama program yang sama dengan kode jurusan (mis. "TSM REGULER").
     */
    private function resolveJurusan(int $institutionId, string $program, string $className, array $aliases, array $byCode, array $byName): ?Jurusan
    {
        $codes = $byCode[$institutionId] ?? [];
        $names = $byName[$institutionId] ?? [];

        $key = $aliases[$program] ?? $aliases[mb_strtoupper(trim($className))] ?? $program;

        if ($key !== '' && isset($codes[$key])) {
            return $codes[$key];
        }
        if ($key !== '' && isset($names[$key])) {
            return $names[$key];
        }

        foreach (preg_split('/\s+/', $program, -1, PREG_SPLIT_NO_EMPTY) as $token) {
            if (isset($codes[$token])) {
                return $codes[$token];
            }
        }

        return null;
    }

    /** "--map=TKRO=TKR" -> ['TKRO' => 'TKR']. Kiri = program (atau nama kelas lengkap), kanan = kode jurusan. */
    private function parseAliases(array $raw): ?array
    {
        $aliases = [];
        foreach ($raw as $pair) {
            $parts = explode('=', (string) $pair, 2);
            $from  = mb_strtoupper(trim($parts[0] ?? ''));
            $to    = mb_strtoupper(trim($parts[1] ?? ''));

            if ($from === '' || $to === '') {
                $this->error("Format --map salah: \"{$pair}\". Gunakan PROGRAM=KODE_JURUSAN, mis. --map=TKRO=TKR");

                return null;
            }
            $aliases[$from] = $to;
        }

        return $aliases;
    }

    private function report(array $mapping, array $unmatched, $jurusans, int $total, int $noClass, int $same, bool $overwrite): void
    {
        $this->line('');
        $this->info("Siswa diperiksa: {$total}" . ($overwrite ? '' : ' (hanya yang jurusannya masih kosong)'));

        if ($mapping) {
            ksort_order($mapping);
            $rows = [];
            foreach ($mapping as $key => $count) {
                [$program, $jurusanId] = explode('|', $key, 2);
                $j = $jurusans->get((int) $jurusanId);
                $rows[] = [$program, $j?->code, $j?->name, $count];
            }
            $this->line('');
            $this->line('Akan diisi:');
            $this->table(['Program (dari kelas)', 'Kode Jurusan', 'Nama Jurusan', 'Siswa'], $rows);
        }

        if ($unmatched) {
            ksort_order($unmatched);
            $rows = [];
            foreach ($unmatched as $program => $info) {
                $classes = array_keys($info['classes']);
                $rows[] = [$program, $info['count'], implode(', ', array_slice($classes, 0, 4)) . (count($classes) > 4 ? ', ...' : '')];
            }
            $this->line('');
            $this->warn('Program tidak cocok dengan code manapun (dilewati). Tambahkan lewat --map=PROGRAM=KODE_JURUSAN:');
            $this->table(['Program', 'Siswa', 'Contoh Kelas'], $rows);
        }

        if ($noClass) {
            $this->warn("{$noClass} siswa dilewati karena belum punya data kelas di std_student_classrooms.");
        }
        if ($same) {
            $this->line("{$same} siswa sudah memakai jurusan yang sama.");
        }
    }
}