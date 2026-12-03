<?php

namespace App\Services\Std;

use App\Imports\ImportExcels;
use App\Models\Ppdb\Jurusan;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import siswa dari Excel (template: public/import-excel/template-excel-import-siswa.xlsx).
 *
 * Alur: parse() membaca file -> validateRows() memeriksa tiap baris (juga dipakai ulang setelah
 * sel diedit di halaman preview) -> commit() menyimpan baris yang valid memakai
 * StudentServices::store() sehingga hasilnya sama dengan form Tambah Siswa.
 *
 * Template: baris 1 judul, baris 2 keterangan wajib/opsional, baris 3 header, data mulai baris 4.
 */
class StudentImportServices
{
    public const HEADER_ROW    = 3;
    public const FIRST_DATA    = 4;
    public const MAX_ROWS      = 1000;
    public const TEMPLATE_PATH = 'import-excel/template-excel-import-siswa.xlsx';

    /**
     * Urutan kolom = urutan kolom di template (A..AR).
     * type: text | long | digits16 | gender | date | class | jurusan | decimal | int | year | distance
     */
    public const COLUMNS = [
        ['key' => 'family_card_number',    'label' => 'KK',                    'required' => true,  'type' => 'digits16', 'group' => 'Identitas & Akademik'],
        ['key' => 'nik',                   'label' => 'NIK',                   'required' => true,  'type' => 'digits16', 'group' => 'Identitas & Akademik'],
        ['key' => 'kip_number',            'label' => 'No. KIP',               'required' => false, 'type' => 'text',     'group' => 'Identitas & Akademik'],
        ['key' => 'name',                  'label' => 'Nama',                  'required' => true,  'type' => 'text',     'group' => 'Identitas & Akademik'],
        ['key' => 'gender',                'label' => 'Gender',                'required' => true,  'type' => 'gender',   'group' => 'Identitas & Akademik'],
        ['key' => 'religion',              'label' => 'Agama',                 'required' => true,  'type' => 'text',     'group' => 'Identitas & Akademik'],
        ['key' => 'birth_place',           'label' => 'Tempat Lahir',          'required' => true,  'type' => 'text',     'group' => 'Identitas & Akademik'],
        ['key' => 'birth_date',            'label' => 'Tanggal Lahir',         'required' => true,  'type' => 'date',     'group' => 'Identitas & Akademik'],
        ['key' => 'class_code',            'label' => 'Kode Kelas',            'required' => true,  'type' => 'class',    'group' => 'Identitas & Akademik'],
        ['key' => 'jurusan_code',          'label' => 'Kode Jurusan',          'required' => true,  'type' => 'jurusan',  'group' => 'Identitas & Akademik'],
        ['key' => 'address',               'label' => 'Alamat',                'required' => true,  'type' => 'long',     'group' => 'Alamat'],
        ['key' => 'village',               'label' => 'Desa',                  'required' => true,  'type' => 'text',     'group' => 'Alamat'],
        ['key' => 'district',              'label' => 'Kecamatan',             'required' => true,  'type' => 'text',     'group' => 'Alamat'],
        ['key' => 'regency',               'label' => 'Kabupaten',             'required' => true,  'type' => 'text',     'group' => 'Alamat'],
        ['key' => 'province',              'label' => 'Provinsi',              'required' => true,  'type' => 'text',     'group' => 'Alamat'],
        ['key' => 'height_cm',             'label' => 'Tinggi Badan',          'required' => false, 'type' => 'decimal',  'group' => 'Fisik & Keluarga'],
        ['key' => 'weight_kg',             'label' => 'Berat Badan',           'required' => false, 'type' => 'decimal',  'group' => 'Fisik & Keluarga'],
        ['key' => 'head_circumference_cm', 'label' => 'Lingkar Kepala',        'required' => false, 'type' => 'decimal',  'group' => 'Fisik & Keluarga'],
        ['key' => 'birth_order',           'label' => 'Anak Ke',               'required' => true,  'type' => 'int',      'group' => 'Fisik & Keluarga'],
        ['key' => 'siblings_count',        'label' => 'Jml Saudara',           'required' => true,  'type' => 'int',      'group' => 'Fisik & Keluarga'],
        ['key' => 'transportation',        'label' => 'Mode Transportasi',     'required' => false, 'type' => 'text',     'group' => 'Transportasi'],
        ['key' => 'distance_to_school',    'label' => 'Jarak ke Sekolah',      'required' => false, 'type' => 'distance', 'group' => 'Transportasi'],
        ['key' => 'travel_time',           'label' => 'Waktu Tempuh',          'required' => false, 'type' => 'text',     'group' => 'Transportasi'],
        ['key' => 'school_name',           'label' => 'Nama Asal Sekolah',     'required' => true,  'type' => 'text',     'group' => 'Asal Sekolah'],
        ['key' => 'school_address',        'label' => 'Alamat Asal Sekolah',   'required' => true,  'type' => 'long',     'group' => 'Asal Sekolah'],
        ['key' => 'school_region',         'label' => 'Dusun Desa Kecamatan Kabupaten', 'required' => true, 'type' => 'long', 'group' => 'Asal Sekolah'],
        ['key' => 'education_level',       'label' => 'Jenjang Sekolah',       'required' => true,  'type' => 'text',     'group' => 'Asal Sekolah'],
        ['key' => 'graduation_year',       'label' => 'Tahun Lulus',           'required' => true,  'type' => 'year',     'group' => 'Asal Sekolah'],
        ['key' => 'father_nik',            'label' => 'NIK Ayah',              'required' => true,  'type' => 'digits16', 'group' => 'Orang Tua'],
        ['key' => 'mother_nik',            'label' => 'NIK Ibu',               'required' => true,  'type' => 'digits16', 'group' => 'Orang Tua'],
        ['key' => 'father_name',           'label' => 'Nama Ayah',             'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'mother_name',           'label' => 'Nama Ibu',              'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'father_birth_date',     'label' => 'Tgl Lahir Ayah',        'required' => true,  'type' => 'date',     'group' => 'Orang Tua'],
        ['key' => 'mother_birth_date',     'label' => 'Tgl Lahir Ibu',         'required' => true,  'type' => 'date',     'group' => 'Orang Tua'],
        ['key' => 'father_education',      'label' => 'Pendidikan Ayah',       'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'mother_education',      'label' => 'Pendidikan Ibu',        'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'father_occupation',     'label' => 'Pekerjaan Ayah',        'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'mother_occupation',     'label' => 'Pekerjaan Ibu',         'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'father_address',        'label' => 'Alamat Ayah',           'required' => true,  'type' => 'long',     'group' => 'Orang Tua'],
        ['key' => 'mother_address',        'label' => 'Alamat Ibu',            'required' => true,  'type' => 'long',     'group' => 'Orang Tua'],
        ['key' => 'father_income',         'label' => 'Penghasilan Ayah',      'required' => false, 'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'mother_income',         'label' => 'Penghasilan Ibu',       'required' => false, 'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'father_status',         'label' => 'Keterangan Ayah',       'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
        ['key' => 'mother_status',         'label' => 'Keterangan Ibu',        'required' => true,  'type' => 'text',     'group' => 'Orang Tua'],
    ];

    // ------------------------------------------------------------------
    // PARSE
    // ------------------------------------------------------------------

    /**
     * Baca file Excel menjadi baris [row => nomor baris Excel, values => [key => string]].
     * Baris yang seluruh selnya kosong dilewati.
     *
     * @throws \RuntimeException bila format file bukan template import siswa
     */
    public function parse(UploadedFile $file): array
    {
        $sheets = Excel::toArray(new ImportExcels, $file);
        $sheet  = $sheets[0] ?? [];

        $this->assertHeader($sheet[self::HEADER_ROW - 1] ?? []);

        $rows = [];
        for ($i = self::FIRST_DATA - 1, $n = count($sheet); $i < $n; $i++) {
            $cells  = array_pad((array) $sheet[$i], count(self::COLUMNS), null);
            $values = [];
            foreach (self::COLUMNS as $idx => $col) {
                $values[$col['key']] = $this->cellToString($cells[$idx] ?? null, $col['type']);
            }

            if (collect($values)->filter(fn ($v) => $v !== '')->isEmpty()) {
                continue;
            }

            $rows[] = ['row' => $i + 1, 'values' => $values];

            if (count($rows) > self::MAX_ROWS) {
                throw new \RuntimeException('Jumlah baris melebihi batas ' . self::MAX_ROWS . ' siswa per file. Bagi file menjadi beberapa bagian.');
            }
        }

        if (!$rows) {
            throw new \RuntimeException('Tidak ada data siswa yang terbaca. Data harus diisi mulai baris ' . self::FIRST_DATA . ' pada template.');
        }

        return $rows;
    }

    protected function assertHeader(array $header): void
    {
        $norm  = fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $s));
        $match = 0;
        foreach (self::COLUMNS as $idx => $col) {
            if ($norm($header[$idx] ?? '') === $norm($col['label'])) {
                $match++;
            }
        }

        // toleran terhadap beda penulisan kecil pada header, tetapi harus jelas berasal dari template ini
        if ($match < 30) {
            throw new \RuntimeException('Format file tidak sesuai template. Unduh template terbaru, isi mulai baris ' . self::FIRST_DATA . ', jangan ubah urutan kolom maupun baris header (baris ' . self::HEADER_ROW . ').');
        }
    }

    protected function cellToString($value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value) && !is_string($value)) {
            if ($type === 'date') {
                try {
                    return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
                } catch (\Throwable $e) {
                    return (string) $value;
                }
            }

            // angka panjang (NIK/KK) jangan berubah menjadi notasi ilmiah
            if (is_float($value) && floor($value) == $value) {
                return number_format($value, 0, '', '');
            }
        }

        return trim((string) $value);
    }

    // ------------------------------------------------------------------
    // VALIDASI
    // ------------------------------------------------------------------

    /**
     * Validasi semua baris. Baris dari client (setelah diedit) dikirim ulang ke sini.
     *
     * @param  array $rows [['row' => int, 'values' => [key => value]], ...]
     * @return array [['row','values'(sudah dinormalkan),'errors'=>[key=>pesan],'valid'=>bool], ...]
     */
    public function validateRows(array $rows): array
    {
        $ctx = $this->context($rows);
        $out = [];

        foreach ($rows as $r) {
            $values = [];
            foreach (self::COLUMNS as $col) {
                $v = Arr::get((array) ($r['values'] ?? []), $col['key']);
                $values[$col['key']] = is_scalar($v) ? trim((string) $v) : '';
            }

            [$values, $errors] = $this->validateRow($values, (int) ($r['row'] ?? 0), $ctx);

            $out[] = [
                'row'    => (int) ($r['row'] ?? 0),
                'values' => $values,
                'errors' => $errors,
                'valid'  => !$errors,
            ];
        }

        return $out;
    }

    /** Data pembanding yang cukup dimuat sekali per permintaan. */
    protected function context(array $rows): array
    {
        $niks = collect($rows)
            ->map(fn ($r) => preg_replace('/\D/', '', (string) Arr::get((array) ($r['values'] ?? []), 'nik')))
            ->filter()->unique()->values()->all();

        $firstRowOfNik = [];
        foreach ($rows as $r) {
            $nik = preg_replace('/\D/', '', (string) Arr::get((array) ($r['values'] ?? []), 'nik'));
            if ($nik !== '' && !isset($firstRowOfNik[$nik])) {
                $firstRowOfNik[$nik] = (int) ($r['row'] ?? 0);
            }
        }

        return [
            'classes'   => StdClass::get(['id', 'code'])->mapWithKeys(fn ($c) => [mb_strtolower(trim((string) $c->code)) => $c->id])->all(),
            'jurusans'  => Jurusan::get(['id', 'code'])->mapWithKeys(fn ($j) => [mb_strtolower(trim((string) $j->code)) => $j->id])->all(),
            'existing'  => $niks ? Student::where('school_institution_id', lembaga()->id)->whereIn('nik', $niks)->pluck('nik')->flip()->all() : [],
            'firstNik'  => $firstRowOfNik,
        ];
    }

    protected function validateRow(array $v, int $rowNo, array $ctx): array
    {
        $errors = [];

        foreach (self::COLUMNS as $col) {
            $key   = $col['key'];
            $label = $col['label'];
            $val   = $v[$key];

            if ($val === '') {
                if ($col['required']) {
                    $errors[$key] = "$label wajib diisi.";
                }
                continue;
            }

            switch ($col['type']) {
                case 'digits16':
                    $digits = preg_replace('/[\s\-.]/', '', $val);
                    if (!preg_match('/^\d{16}$/', $digits)) {
                        $errors[$key] = "$label harus 16 digit angka.";
                    } else {
                        $v[$key] = $digits;
                    }
                    break;

                case 'gender':
                    $g = strtoupper($val);
                    $g = ['L' => 'L', 'P' => 'P', 'LAKI-LAKI' => 'L', 'LAKI LAKI' => 'L', 'PEREMPUAN' => 'P'][$g] ?? null;
                    $g ? $v[$key] = $g : $errors[$key] = "$label harus L atau P.";
                    break;

                case 'date':
                    $d = $this->parseDate($val);
                    if (!$d) {
                        $errors[$key] = "$label tidak valid, gunakan format YYYY-MM-DD (contoh 2010-05-08).";
                    } elseif ($d->year < 1900 || $d->isFuture()) {
                        $errors[$key] = "$label tidak masuk akal (di luar rentang 1900 sampai hari ini).";
                    } else {
                        $v[$key] = $d->format('Y-m-d');
                    }
                    break;

                case 'class':
                    if (!isset($ctx['classes'][mb_strtolower($val)])) {
                        $errors[$key] = "Kode Kelas \"$val\" tidak ditemukan di menu Kelas.";
                    }
                    break;

                case 'jurusan':
                    if (!isset($ctx['jurusans'][mb_strtolower($val)])) {
                        $errors[$key] = "Kode Jurusan \"$val\" tidak ditemukan.";
                    }
                    break;

                case 'decimal':
                    $n = str_replace(',', '.', $val);
                    if (!preg_match('/^\d+(\.\d+)?$/', $n) || (float) $n > 9999.99) {
                        $errors[$key] = "$label harus berupa angka (maks. 9999.99).";
                    } else {
                        $v[$key] = $n;
                    }
                    break;

                case 'int':
                    if (!preg_match('/^\d{1,5}$/', $val) || (int) $val > 65535) {
                        $errors[$key] = "$label harus berupa bilangan bulat.";
                    }
                    break;

                case 'year':
                    if (!preg_match('/^\d{4}$/', $val) || (int) $val < 1900 || (int) $val > 2100) {
                        $errors[$key] = "$label harus berupa tahun 4 digit (contoh 2026).";
                    }
                    break;

                case 'distance':
                    if (!preg_match('/\d+([.,]\d+)?/', $val)) {
                        $errors[$key] = "$label harus berisi angka (contoh 5.3 km).";
                    }
                    break;

                case 'long':
                    if (mb_strlen($val) > 1000) {
                        $errors[$key] = "$label maksimal 1000 karakter.";
                    }
                    break;

                default:
                    if (mb_strlen($val) > 255) {
                        $errors[$key] = "$label maksimal 255 karakter.";
                    }
            }
        }

        // duplikat NIK siswa (di database dan di dalam file)
        $nik = $v['nik'];
        if ($nik !== '' && !isset($errors['nik'])) {
            if (isset($ctx['existing'][$nik])) {
                $errors['nik'] = 'NIK sudah terdaftar sebagai siswa.';
            } elseif (($ctx['firstNik'][$nik] ?? $rowNo) !== $rowNo) {
                $errors['nik'] = 'NIK ganda di dalam file (sama dengan baris ' . $ctx['firstNik'][$nik] . ').';
            }
        }

        return [$v, $errors];
    }

    protected function parseDate(string $value): ?Carbon
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'j/n/Y', 'j-n-Y', 'Y-n-j'] as $format) {
            $d   = DateTime::createFromFormat('!' . $format, $value);
            $err = DateTime::getLastErrors();

            if ($d && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
                return Carbon::instance($d);
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    // COMMIT
    // ------------------------------------------------------------------

    /**
     * Simpan baris yang valid. Baris yang gagal validasi dilewati dan dikembalikan beserta keterangannya,
     * sehingga bisa diperbaiki lalu diimport lagi. Tiap siswa disimpan dalam transaksi sendiri
     * (StudentServices::store), jadi kegagalan satu baris tidak membatalkan baris lain.
     *
     * @return array ['imported' => int, 'failed' => int, 'rows' => [['row','imported','errors']]]
     */
    public function commit(array $rows): array
    {
        $year     = AcademicYear::where('status', 'Active')->first();
        $semester = Semester::where('status', 'Active')->first();
        if (!$year || !$semester) {
            throw new \RuntimeException('Tahun akademik dan semester aktif belum diatur. Aktifkan terlebih dahulu sebelum import siswa.');
        }

        $ctx      = $this->context($rows);
        $service  = new StudentServices();
        $results  = [];
        $imported = 0;

        foreach ($this->validateRows($rows) as $r) {
            if (!$r['valid']) {
                $results[] = ['row' => $r['row'], 'imported' => false, 'values' => $r['values'], 'errors' => $r['errors']];
                continue;
            }

            $request  = Request::create('/', 'POST', $this->toStudentInput($r['values'], $ctx, $year->id));
            $response = $service->store($request);
            $body     = method_exists($response, 'getData') ? (array) $response->getData(true) : [];

            if (($body['status'] ?? false) === true) {
                $imported++;
                $results[] = ['row' => $r['row'], 'imported' => true];
            } else {
                $results[] = [
                    'row' => $r['row'], 'imported' => false, 'values' => $r['values'],
                    'errors' => ['_row' => 'Gagal menyimpan: ' . ($body['message'] ?? 'kesalahan tidak diketahui')],
                ];
            }
        }

        return ['imported' => $imported, 'failed' => count($results) - $imported, 'rows' => $results];
    }

    /** Petakan nilai baris ke struktur input yang sama dengan form Tambah Siswa. */
    protected function toStudentInput(array $v, array $ctx, int $academicYearId): array
    {
        $date = fn ($k) => $v[$k] !== '' ? $v[$k] : null;

        $parent = fn ($p) => [
            'name'       => $v["{$p}_name"],
            'nik'        => $v["{$p}_nik"],
            'birth_date' => $date("{$p}_birth_date"),
            'education'  => $v["{$p}_education"],
            'occupation' => $v["{$p}_occupation"],
            'income'     => $v["{$p}_income"],
            'address'    => $v["{$p}_address"],
            'status'     => $v["{$p}_status"],
        ];

        $hasBody = $v['height_cm'] !== '' || $v['weight_kg'] !== '' || $v['head_circumference_cm'] !== '';
        $distance = null;
        if ($v['distance_to_school'] !== '' && preg_match('/\d+([.,]\d+)?/', $v['distance_to_school'], $m)) {
            $distance = str_replace(',', '.', $m[0]);   // satuan dianggap km
        }

        $input = [
            'status'              => 'Aktif',
            'class_id'            => $ctx['classes'][mb_strtolower($v['class_code'])],
            'major_id'          => $ctx['jurusans'][mb_strtolower($v['jurusan_code'])],
            'name'                => $v['name'],
            'gender'              => $v['gender'],
            'nik'                 => $v['nik'],
            'family_card_number'  => $v['family_card_number'],
            'birth_place'         => $v['birth_place'],
            'birth_date'          => $date('birth_date'),
            'religion'            => $v['religion'],
            'birth_order'         => $v['birth_order'],
            'siblings_count'      => $v['siblings_count'],

            'addresses'  => ['domicile' => [
                'address'  => $v['address'],
                'village'  => $v['village'],
                'district' => $v['district'],
                'regency'  => $v['regency'],
                'province' => $v['province'],
            ]],
            'parents'    => ['father' => $parent('father'), 'mother' => $parent('mother')],
            'education'  => [
                'school_name'     => $v['school_name'],
                'school_address'  => $v['school_address'],
                'education_level' => $v['education_level'],
                'graduation_year' => $v['graduation_year'],
                'notes'           => $v['school_region'] !== '' ? 'Wilayah asal sekolah: ' . $v['school_region'] : null,
            ],
            'enrollment' => ['academic_year_id' => $academicYearId],
            'transportation' => [
                'transportation'        => $v['transportation'],
                'distance_to_school_km' => $distance,
                'travel_time'           => $v['travel_time'],
            ],
        ];

        if ($hasBody) {
            $input['measurement'] = [
                'height_cm'             => $v['height_cm'],
                'weight_kg'             => $v['weight_kg'],
                'head_circumference_cm' => $v['head_circumference_cm'],
                'measurement_date'      => now()->toDateString(),
            ];
        }

        if ($v['kip_number'] !== '') {
            $input['assistance'] = ['is_kip_recipient' => 1, 'kip_number' => $v['kip_number']];
        }

        return $input;
    }
}
