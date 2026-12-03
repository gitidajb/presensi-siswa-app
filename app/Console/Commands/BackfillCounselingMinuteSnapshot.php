<?php

namespace App\Console\Commands;

use App\Models\Edu\StudentCounselingMinute;
use App\Services\Edu\StudentCounselingMinuteServices;
use Illuminate\Console\Command;

class BackfillCounselingMinuteSnapshot extends Command
{
    protected $signature = 'counseling-minute:backfill-snapshot
                            {--freeze : Bekukan juga berita acara yang belum punya snapshot (memakai data siswa saat ini)}';

    protected $description = 'Lengkapi snapshot berita acara konseling lama dengan periode (tahun ajaran, semester) dan category_id pelanggaran, agar bisa difilter';

    public function handle(StudentCounselingMinuteServices $service): int
    {
        $updated = $frozen = $skipped = 0;

        StudentCounselingMinute::withoutGlobalScopes()
            ->with(['violation.academicYear', 'violation.semester'])
            ->chunkById(200, function ($rows) use ($service, &$updated, &$frozen, &$skipped) {
                foreach ($rows as $m) {
                    $snap = $service->decodeSnapshot($m->snapshot);

                    if (!$snap) {
                        if ($this->option('freeze')) {
                            $service->freezeSnapshot($m);
                            $frozen++;
                        } else {
                            $skipped++;
                        }
                        continue;
                    }

                    $v     = $m->violation;
                    $dirty = false;

                    if (!array_key_exists('period', $snap)) {
                        $snap['period'] = $service->snapshotPeriod($v);
                        $dirty = true;
                    }
                    if ($v && is_array($snap['violation'] ?? null) && !array_key_exists('category_id', $snap['violation'])) {
                        $snap['violation']['category_id'] = $v->category_id;
                        $dirty = true;
                    }

                    if ($dirty) {
                        $m->updateQuietly(['snapshot' => json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                        $updated++;
                    }
                }
            });

        $this->table(['Snapshot dilengkapi', 'Snapshot dibekukan', 'Dilewati (tanpa snapshot)'], [[$updated, $frozen, $skipped]]);

        return self::SUCCESS;
    }
}
