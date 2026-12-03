<?php

namespace App\Services\Core;

use App\Models\Core\Attendance;
use App\Models\Core\Person;
use App\Models\Edu\Personnel;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Data untuk halaman dashboard admin (pages/home.blade.php).
 * Memakai ScanDashboardServices untuk fase waktu, pengumuman & timeline, lalu menambah
 * komposisi kehadiran hari ini, tren 7 hari, dan ringkasan jumlah data.
 */
class AdminDashboardServices
{
    protected const DAYS_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    public function build(): array
    {
        $now       = Carbon::now();
        $lembagaId = lembaga()?->id;
        $scan      = app(ScanDashboardServices::class)->build();
        $total     = (int) ($scan['stats']['total'] ?? 0);

        $trend = $this->trend($lembagaId, $now, $total);
        // dd($trend);
        $today = end($trend);

        return [
            'now'           => $now,
            'scan'          => $scan,
            'total'         => $total,
            'today'         => $today,
            'donut'         => $this->donut($today, $total),
            'trend'         => $trend,
            'classes'       => $this->safeCount(fn () => StdClass::query()->count()),
            'personnel'     => $this->safeCount(fn () => Personnel::query()->count()),
            'announcements' => array_slice($scan['announcements'] ?? [], 0, 4),
            'latest'        => array_slice($scan['timeline']['terbaru'] ?? [], 0, 6),
            'attention'     => array_slice(
                array_merge($scan['timeline']['terlambat'] ?? [], $scan['timeline']['toleransi'] ?? []),
                0,
                5
            ),
        ];
    }

    /**
     * Rekap 7 hari terakhir (termasuk hari ini). Elemen terakhir = hari ini.
     * Tiap hari: ontime, tol, late, izin, sakit, alpa, hadir (= ontime+tol+late), present_pct.
     */
    protected function trend($lembagaId, Carbon $now, int $total): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $days[$d->toDateString()] = [
                'date' => $d->toDateString(), 'label' => self::DAYS_ID[$d->dayOfWeek], 'day' => $d->format('d'),
                'ontime' => 0, 'tol' => 0, 'late' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'bebas' => 0,
            ];
        }

        try {
            $persons = Person::query()
                ->where('referenceable_type', Student::class)
                ->where('status', 'active')
                ->when($lembagaId, fn ($q) => $q->where('school_institution_id', $lembagaId))
                ->select('id');

            $rows = Attendance::query()
                ->when($lembagaId, fn ($q) => $q->where('school_institution_id', $lembagaId))
                ->whereDate('date', '>=', array_key_first($days))
                ->whereDate('date', '<=', $now->toDateString())
                ->whereIn('person_id', $persons)
                ->selectRaw('date, status, status_in, check_in, COUNT(*) as c')
                ->groupBy('date', 'status', 'status_in', 'check_in')
                ->get();

            foreach ($rows as $r) {
                $key = Carbon::parse($r->date)->toDateString();
                if (!isset($days[$key])) {
                    continue;
                }
                $c = (int) $r->c;
                if ($r->status === 'Hadir') {
                    if ($r->check_in === null) {
                        continue;
                    }
                    $si = strtolower(trim((string) $r->status_in));
                    $days[$key][$si === 'lambat' ? 'late' : ($si === 'toleransi' ? 'tol' : 'ontime')] += $c;
                } elseif (in_array($r->status, ['Izin', 'Sakit', 'Alpa', 'Bebas'], true)) {
                    $days[$key][strtolower($r->status)] += $c;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AdminDashboard trend gagal: ' . $e->getMessage());
        }

        return array_values(array_map(function ($d) use ($total) {
            $d['hadir']       = $d['ontime'] + $d['tol'] + $d['late'];
            $base             = max($total, $d['hadir'] + $d['izin'] + $d['sakit'] + $d['alpa'], 1);
            $d['base']        = $base;
            $d['present_pct'] = round($d['hadir'] / $base * 100);

            return $d;
        }, $days));
    }

    /** Segmen donut komposisi kehadiran hari ini + string conic-gradient. */
    protected function donut(array $t, int $total): array
    {
        $sum   = $t['hadir'] + $t['izin'] + $t['sakit'] + $t['alpa'] + $t['bebas'];
        $belum = max(0, $total - $sum);

        $segments = [
            ['label' => 'Tepat Waktu', 'count' => $t['ontime'], 'color' => '#10b981'],
            ['label' => 'Toleransi',   'count' => $t['tol'],    'color' => '#f59e0b'],
            ['label' => 'Terlambat',   'count' => $t['late'],   'color' => '#f43f5e'],
            ['label' => 'Izin',        'count' => $t['izin'],   'color' => '#38bdf8'],
            ['label' => 'Sakit',       'count' => $t['sakit'],  'color' => '#8b5cf6'],
            ['label' => 'Alpa',        'count' => $t['alpa'],   'color' => '#be1a1dff'],
            ['label' => 'Bebas',       'count' => $t['bebas'],  'color' => '#475569'],
            ['label' => 'Belum Absen', 'count' => $belum,       'color' => '#e2e8f0'],
        ];

        $base = max($total, $sum, 1);
        $acc  = 0;
        $stops = [];
        foreach ($segments as &$s) {
            $s['pct'] = round($s['count'] / $base * 100, 1);
            if ($s['count'] > 0) {
                $from = $acc;
                $acc += $s['count'] / $base * 100;
                $stops[] = "{$s['color']} {$from}% {$acc}%";
            }
        }
        unset($s);

        return [
            'segments' => $segments,
            'gradient' => $stops ? 'conic-gradient(' . implode(',', $stops) . ')' : 'conic-gradient(#e2e8f0 0 100%)',
            'pct'      => (int) round($t['hadir'] / $base * 100),
        ];
    }

    protected function safeCount(\Closure $fn): int
    {
        try {
            return (int) $fn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
