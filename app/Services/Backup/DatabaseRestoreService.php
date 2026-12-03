<?php

namespace App\Services\Backup;

use App\Services\GoogleDriveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pemulihan database dari file backup (.sql.gz) buatan DatabaseBackupService.
 * File dibaca per baris (streaming) sehingga aman untuk backup besar.
 */
class DatabaseRestoreService
{
    /** <database>_<tahun-bulan-hari>_<jam-menit-detik>.sql.gz */
    public const NAME_PATTERN = '/^(.+)_(\d{4}-\d{2}-\d{2})_(\d{2}-\d{2}-\d{2})\.sql\.gz$/';

    /**
     * Daftar backup di Google Drive, terbaru lebih dulu.
     *
     * @return array<int, array{id:string,name:string,database:string,at:Carbon,size:int}>
     */
    public function listDriveBackups(): array
    {
        $google = app(GoogleDriveService::class);
        $result = [];

        foreach ($google->findByAppProperty('type', (string) config('db_backup.marker')) as $file) {
            if (!preg_match(self::NAME_PATTERN, (string) $file['name'], $m)) {
                continue;
            }

            $result[] = [
                'id'       => $file['id'],
                'name'     => $file['name'],
                'database' => $m[1],
                'at'       => Carbon::createFromFormat('Y-m-d H-i-s', $m[2] . ' ' . $m[3]),
                'size'     => (int) ($file['size'] ?? 0),
            ];
        }

        usort_order($result, fn ($a, $b) => $b['at']->getTimestamp() <=> $a['at']->getTimestamp());

        return $result;
    }

    /** Unduh satu backup dari Drive ke folder sementara; mengembalikan path file lokal. */
    public function download(array $file): string
    {
        $dir = rtrim((string) config('db_backup.local_path'), '/\\') . DIRECTORY_SEPARATOR . 'restore';

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Folder sementara tidak dapat dibuat: {$dir}");
        }

        $dest = $dir . DIRECTORY_SEPARATOR . $file['name'];

        app(GoogleDriveService::class)->downloadToFile($file['id'], $dest);

        return $dest;
    }

    /**
     * Periksa file SEBELUM ada data yang disentuh: format benar, tidak terpotong, tidak rusak.
     *
     * @return array{database:string,tables:int,rows:int}
     */
    public function inspect(string $path): array
    {
        $gz = @gzopen($path, 'rb');

        if (!$gz) {
            throw new \RuntimeException("File backup tidak dapat dibuka: {$path}");
        }

        try {
            if (!preg_match('/^-- Backup database `(.+)`/', (string) gzgets($gz, 4096), $m)) {
                throw new \RuntimeException('Bukan file backup database buatan aplikasi ini.');
            }

            $tail = '';

            while (!gzeof($gz)) {
                $chunk = gzread($gz, 1048576);

                if ($chunk === false) {
                    throw new \RuntimeException('File backup rusak (gagal dekompresi).');
                }

                if ($chunk === '') {
                    break;
                }

                $tail = substr($tail . $chunk, -512);
            }
        } finally {
            gzclose($gz);
        }

        if (!preg_match('/-- Selesai: (\d+) tabel, (\d+) baris/', $tail, $s)) {
            throw new \RuntimeException('File backup tidak lengkap (terpotong saat dibuat / diunduh).');
        }

        return ['database' => $m[1], 'tables' => (int) $s[1], 'rows' => (int) $s[2]];
    }

    /**
     * Jalankan isi backup ke database aktif. Tabel di dalam backup dibuat ulang (DROP + CREATE + INSERT).
     * $fresh = true: SEMUA tabel dihapus dulu, sehingga hasilnya persis sama dengan isi backup.
     *
     * @param callable|null $onTable dipanggil dengan nama tabel setiap kali tabel mulai dipulihkan
     * @return array{statements:int,tables:int}
     */
    public function restore(string $path, bool $fresh = false, ?callable $onTable = null): array
    {
        $conn = DB::connection();

        if ($conn->getDriverName() === 'pgsql') {
            return $this->restorePostgres($path, $fresh, $onTable);
        }

        if ($conn->getDriverName() !== 'mysql') {
            throw new \RuntimeException('Pemulihan hanya mendukung MySQL / MariaDB / PostgreSQL.');
        }

        $gz = @gzopen($path, 'rb');

        if (!$gz) {
            throw new \RuntimeException("File backup tidak dapat dibuka: {$path}");
        }

        if ($fresh) {
            $conn->getSchemaBuilder()->dropAllTables();
        }

        $quoted       = "/'(?:[^'\\\\]++|\\\\.)*+'/s";   // string berkutip lengkap dalam satu baris
        $buffer       = '';
        $needFullScan = false;
        $statements   = 0;
        $tables       = 0;

        try {
            while (($line = gzgets($gz)) !== false) {
                if ($buffer === '') {
                    $trim = trim($line);

                    if ($trim === '' || str_starts_with($trim, '--')) {
                        continue;   // baris kosong / komentar di antara perintah
                    }
                }

                $buffer .= $line;

                // Buang semua string berkutip yang lengkap; bila masih tersisa tanda kutip, string belum selesai.
                $probe = preg_replace($quoted, 'S', $line);

                if ($probe === null) {
                    $probe        = $line;
                    $needFullScan = true;
                } elseif (str_contains($probe, "'")) {
                    $needFullScan = true;
                }

                if (!str_ends_with(rtrim($probe), ';')) {
                    continue;
                }

                if ($needFullScan && !$this->isComplete($buffer)) {
                    continue;   // ";" ada di dalam string, perintah belum selesai
                }

                if (preg_match('/^CREATE TABLE `([^`]+)`/', $buffer, $m)) {
                    $tables++;
                    $onTable && $onTable($m[1]);
                }

                $conn->unprepared($buffer);

                $statements++;
                $buffer       = '';
                $needFullScan = false;
            }
        } finally {
            gzclose($gz);
        }

        if (trim($buffer) !== '') {
            throw new \RuntimeException('File backup terpotong: ada perintah SQL yang tidak lengkap.');
        }

        return ['statements' => $statements, 'tables' => $tables];
    }

    /** Pemindaian karakter penuh (jalur lambat, jarang dipakai): perintah selesai bila ";" berada di luar string. */
    protected function isComplete(string $sql): bool
    {
        $quote = null;
        $len   = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];

            if ($quote !== null) {
                if ($c === '\\' && $quote !== '`') {
                    $i++;   // karakter setelah backslash di-escape
                    continue;
                }

                if ($c === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($c === "'" || $c === '"' || $c === '`') {
                $quote = $c;
            }
        }

        return $quote === null && str_ends_with(rtrim($sql), ';');
    }

    /**
     * Pemulihan PostgreSQL: isi dump dialirkan ke `psql` dalam satu transaksi (gagal = tidak ada yang berubah).
     * Dump dibuat dengan --clean --if-exists, jadi tabel di dalam backup di-DROP lalu dibuat ulang.
     *
     * @return array{statements:int,tables:int}
     */
    protected function restorePostgres(string $path, bool $fresh, ?callable $onTable): array
    {
        $conn = DB::connection();
        $cfg  = $conn->getConfig();
        $bin  = (string) config('db_backup.psql_path', 'psql');

        $gz = @gzopen($path, 'rb');

        if (!$gz) {
            throw new \RuntimeException("File backup tidak dapat dibuka: {$path}");
        }

        if ($fresh) {
            $conn->getSchemaBuilder()->dropAllTables();
        }

        $cmd = [
            $bin, '--quiet', '--set', 'ON_ERROR_STOP=1', '--single-transaction',
            '--host', (string) ($cfg['host'] ?? '127.0.0.1'),
            '--port', (string) ($cfg['port'] ?? 5432),
            '--username', (string) ($cfg['username'] ?? ''),
            '--dbname', $conn->getDatabaseName(),
        ];

        $errFile = tempnam(sys_get_temp_dir(), 'psql_err_');
        $env     = array_merge(getenv() ?: [], ['PGPASSWORD' => (string) ($cfg['password'] ?? '')]);
        $proc    = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', $errFile, 'w']], $pipes, null, $env);

        if (!is_resource($proc)) {
            gzclose($gz);
            @unlink($errFile);
            throw new \RuntimeException("psql tidak dapat dijalankan ({$bin}). Pastikan postgresql-client terpasang.");
        }

        $tables = 0;

        try {
            while (($line = gzgets($gz)) !== false) {
                if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?(?:\w+\.)?"?(\w+)"?\s/', $line, $m)) {
                    $tables++;
                    $onTable && $onTable($m[1]);
                }

                fwrite($pipes[0], $line);
            }
        } finally {
            gzclose($gz);
            fclose($pipes[0]);
        }

        $exit = proc_close($proc);
        $err  = trim((string) @file_get_contents($errFile));
        @unlink($errFile);

        if ($exit !== 0) {
            throw new \RuntimeException('Pemulihan gagal (tidak ada perubahan yang disimpan): ' . $err);
        }

        return ['statements' => 0, 'tables' => $tables];
    }
}
