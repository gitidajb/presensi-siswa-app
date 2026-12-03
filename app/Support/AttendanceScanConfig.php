<?php

namespace App\Support;

/**
 * KONFIGURASI scan presensi SETELAH jam presensi ditutup. Ubah konstanta di bawah sesuai kebutuhan.
 *
 *  - Setelah absen masuk ditutup  : max_check_in .. min_check_out, dan siswa yang belum check in
 *                                   tetapi absen keluar sudah dibuka.
 *  - Setelah absen keluar ditutup : lewat max_check_out.
 *
 * status_in / status_out TIDAK diatur di sini: keduanya tetap mengikuti jam (Lambat, On time, Lebih Awal).
 * Konstanta ini hanya menentukan boleh/tidaknya scan dan kolom `status` utama.
 */
class AttendanceScanConfig
{
    /** Izinkan scan setelah absen masuk ditutup. */
    public const ALLOW_AFTER_CHECKIN_CLOSED = true;

    /** Status utama untuk scan setelah absen masuk ditutup: 'Alpa' atau 'Hadir'. */
    public const STATUS_AFTER_CHECKIN_CLOSED = 'Alpa';

    /** Izinkan scan setelah absen keluar ditutup (siswa yang belum check in dicatat check in + out sekaligus). */
    public const ALLOW_AFTER_CHECKOUT_CLOSED = false;

    /** Status utama untuk scan setelah absen keluar ditutup (siswa yang belum check in): 'Alpa' atau 'Hadir'. */
    public const STATUS_AFTER_CHECKOUT_CLOSED = 'Alpa';

    /** Catatan otomatis pada absensi yang dibuat setelah ditutup (null = tanpa catatan). */
    public const CLOSED_NOTE = 'Absen setelah presensi ditutup';

    public static function allowAfterCheckInClosed(): bool
    {
        return self::ALLOW_AFTER_CHECKIN_CLOSED;
    }

    public static function statusAfterCheckInClosed(): string
    {
        return self::STATUS_AFTER_CHECKIN_CLOSED;
    }

    public static function allowAfterCheckOutClosed(): bool
    {
        return self::ALLOW_AFTER_CHECKOUT_CLOSED;
    }

    public static function statusAfterCheckOutClosed(): string
    {
        return self::STATUS_AFTER_CHECKOUT_CLOSED;
    }

    public static function closedNote(): ?string
    {
        return self::CLOSED_NOTE;
    }
}
