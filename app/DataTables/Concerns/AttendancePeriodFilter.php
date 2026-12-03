<?php

namespace App\DataTables\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * Filter periode untuk rekap absensi: tahun ajaran, semester, start_date, end_date.
 * Parameter dibaca dari request: academic_year_id, semester_id, start_date, end_date (Y-m-d).
 *
 * Aturan tanggal:
 *  - start_date/end_date diisi         -> dipakai (salah satu kosong dilengkapi otomatis)
 *  - kosong, tahun ajaran/semester dipilih -> seluruh periode itu (tanpa batas tanggal)
 *  - kosong semua                      -> awal bulan ini s/d hari ini
 */
trait AttendancePeriodFilter
{
    /**
     * Validasi periode (dipanggil dari query()):
     *  - format tanggal Y-m-d
     *  - End Date sama dengan atau setelah Start Date
     *
     * @throws ValidationException
     */
    protected function assertValidPeriod(): void
    {
        $errors = [];
        $start = $this->periodDate(request('start_date'));
        $end   = $this->periodDate(request('end_date'));

        foreach (['start_date', 'end_date'] as $field) {
            if (request($field) && !$this->periodDate(request($field))) {
                $errors[$field] = 'Format tanggal tidak valid.';
            }
        }

        if ($start && $end && $end < $start) {
            $errors['end_date'] = 'End Date harus sama dengan atau setelah Start Date.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function periodDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);

        return ($d && $d->format('Y-m-d') === $value) ? $value : null;
    }

    /** @return array{0:string,1:string}|null null = tanpa batas tanggal */
    protected function dateRange(): ?array
    {
        $start = $this->periodDate(request('start_date'));
        $end   = $this->periodDate(request('end_date'));

        if ($start || $end) {
            $start = $start ?: date('Y-m-01', strtotime($end));
            $end   = $end ?: date('Y-m-d');

            return $start <= $end ? [$start, $end] : [$end, $start];
        }

        if (request('academic_year_id') || request('semester_id')) {
            return null;
        }

        return [date('Y-m-01'), date('Y-m-d')];
    }

    /**
     * Terapkan periode ke query absensi (Attendance langsung, atau relasi attendances siswa
     * yang melewati snapshot). Kolom diberi prefix core_attendances karena tabel snapshot
     * punya kolom bernama sama (mis. status).
     */
    protected function periodScope($query)
    {
        if ($range = $this->dateRange()) {
            $query->whereBetween('core_attendances.date', $range);
        }

        if ($yearId = request('academic_year_id')) {
            $query->whereHas('academicYearSnapshot', fn ($s) => $s->where('academic_year_id', $yearId));
        }

        if ($semesterId = request('semester_id')) {
            $query->whereHas('semesterSnapshot', fn ($s) => $s->where('semester_id', $semesterId));
        }

        return $query;
    }
}