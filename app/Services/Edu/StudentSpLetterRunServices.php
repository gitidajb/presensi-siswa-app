<?php

namespace App\Services\Edu;

use App\Services\Core\AttendanceAutomaticProcessServices;
use App\Services\Core\ScanDashboardServices;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Pembuatan draf Surat Peringatan otomatis (dijalankan tiap menit oleh scheduler, meniru alur Job Alpa).
 *
 * Aturan:
 *  - Waktu draf dibentuk diatur oleh konstanta GENERATE_AFTER (ubah satu baris sesuai permintaan client):
 *      * AFTER_CHECKOUT_CLOSED : setelah absen keluar ditutup (lewat max_check_out).
 *                                Bila max_check_out kosong, sejak jam pulang. (DEFAULT, disarankan)
 *      * AFTER_CHECKIN_CLOSED  : setelah absen masuk ditutup (lewat max_check_in).
 *  - Jeda GRACE_MINUTES setelah penutupan dipakai agar Job Alpa (yang ikut terpicu pada menit penutupan
 *    bila ALPHA_AFTER = checkout) selesai menulis Alpa & poin hari itu sebelum poin dihitung.
 *  - Hari tanpa jadwal presensi aktif (libur) dilewati.
 *  - Berjalan SEKALI per hari per lembaga: setelah sukses, penanda disimpan di cache sampai akhir hari.
 *    Poin yang berubah sesudahnya ikut terdeteksi pada hari berikutnya. detectAndGenerate() sendiri
 *    aman dijalankan berulang (tidak menggandakan draf).
 */
class StudentSpLetterRunServices extends AttendanceAutomaticProcessServices
{
    /** Draf dibentuk setelah absen masuk ditutup. */
    public const AFTER_CHECKIN_CLOSED = 'checkin_closed';

    /** Draf dibentuk setelah absen keluar ditutup. */
    public const AFTER_CHECKOUT_CLOSED = 'checkout_closed';

    /**
     * KONFIGURASI: kapan draf SP dibentuk.
     * Isi dengan self::AFTER_CHECKIN_CLOSED atau self::AFTER_CHECKOUT_CLOSED.
     */
    public const GENERATE_AFTER = self::AFTER_CHECKOUT_CLOSED;

    /** KONFIGURASI: jeda (menit) setelah penutupan sebelum draf dibentuk. */
    public const GRACE_MINUTES = 5;

    /**
     * @param bool $force true = abaikan gerbang waktu & penanda harian (untuk command manual)
     * @return array{status:string, phase:?string, trigger:string, created:int}
     */
    public function runGenerate(?Carbon $now = null, bool $force = false): array
    {
        $now ??= Carbon::now();

        $summary = [
            'status'  => 'skipped',
            'phase'   => null,
            'trigger' => $this->generateAfter(),
            'created' => 0,
        ];

        if ($force) {
            $summary['status']  = 'done';
            $summary['created'] = (new StudentSpLetterServices())->detectAndGenerate();
            return $summary;
        }

        $institution = lembaga();
        if (!$institution) {
            $summary['status'] = 'no_institution';
            return $summary;
        }

        $schedule = $this->scheduleFor($institution, $now);

        if (!$schedule || !$schedule->is_active) {
            $summary['status'] = 'no_schedule';
            return $summary;
        }

        $phase = (new ScanDashboardServices())->phase($schedule, $now)['key'];
        $summary['phase'] = $phase;

        if (!$this->isGenerateTime($schedule, $phase, $now)) {
            $summary['status'] = 'not_closed';
            return $summary;
        }

        $marker = 'sp-letter:generated:' . $institution->id . ':' . $now->toDateString();
        if (Cache::has($marker)) {
            $summary['status'] = 'already_done';
            return $summary;
        }

        $summary['created'] = (new StudentSpLetterServices())->detectAndGenerate();
        $summary['status']  = 'done';

        // Penanda hanya ditulis bila detectAndGenerate() selesai tanpa error (error -> dicoba lagi menit berikutnya)
        Cache::put($marker, $now->toDateTimeString(), $now->copy()->endOfDay());

        Log::info('Job draf SP dijalankan', $summary + ['at' => $now->toDateTimeString()]);

        return $summary;
    }

    /** Nilai GENERATE_AFTER yang valid (selain itu dianggap AFTER_CHECKOUT_CLOSED). */
    protected function generateAfter(): string
    {
        return self::GENERATE_AFTER === self::AFTER_CHECKIN_CLOSED
            ? self::AFTER_CHECKIN_CLOSED
            : self::AFTER_CHECKOUT_CLOSED;
    }

    /**
     * Apakah sekarang sudah waktunya membentuk draf SP menurut GENERATE_AFTER:
     * fase presensi sudah lewat penutupan DAN jeda GRACE_MINUTES telah terpenuhi.
     * $phase = kunci fase dari ScanDashboardServices::phase().
     */
    protected function isGenerateTime($schedule, string $phase, Carbon $now): bool
    {
        if ($this->generateAfter() === self::AFTER_CHECKIN_CLOSED) {
            $closed = in_array($phase, ['checkin_closed', 'checkout_early', 'checkout', 'done'], true);
            $time   = $schedule->max_check_in ?: ($schedule->min_check_out ?: $schedule->end_time);
        } else {
            // Absen keluar ditutup: fase done, atau (tanpa max_check_out) sejak fase check out.
            $closed = $phase === 'done' || (!$schedule->max_check_out && $phase === 'checkout');
            $time   = $schedule->max_check_out ?: $schedule->end_time;
        }

        if (!$closed || blank($time)) {
            return false;
        }

        $closedAt = $now->copy()->startOfDay()->addSeconds(Carbon::parse($time)->secondsSinceMidnight());

        return $now->greaterThanOrEqualTo($closedAt->addMinutes(self::GRACE_MINUTES));
    }
}