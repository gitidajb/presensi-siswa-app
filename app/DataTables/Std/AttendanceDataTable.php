<?php

namespace App\DataTables\Std;

use App\DataTables\Concerns\AttendancePeriodFilter;
use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\Attendance;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Services\Std\AttendanceManualServices;
use App\Support\Rbac;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

/**
 * Daftar absensi siswa (CRUD manual) dengan filter yang sama seperti Ringkasan Absensi:
 * tahun ajaran, semester, kelas, start date, end date (trait AttendancePeriodFilter),
 * ditambah filter status dan filter kolom (nama, kelas, status).
 *
 * Filter tanggal tunggal (request "date", Y-m-d): bila diisi, hanya absensi pada tanggal itu yang tampil
 * dan start_date / end_date diabaikan. Kosong = perilaku periode seperti biasa.
 */
class AttendanceDataTable extends DataTable
{
    use AttendancePeriodFilter {
        assertValidPeriod as protected assertValidRangePeriod;
        dateRange as protected rangePeriod;
    }

    private const STATUS_STYLES = [
        'Hadir'      => ['#D4EDE8', '#15806B', 'HD'], // Nuansa Teal lembut (seperti tombol Excel)
        'On Time'    => ['#DCFCE7', '#16803C', 'OT'], // Nuansa Green segar
        'On time'    => ['#DCFCE7', '#16803C', 'OT'], // Nuansa Green segar
        'Lebih Awal' => ['#D3EDF4', '#B92525', 'LA'], // Nuansa Cyan/Biru laut (seperti tombol Copy)
        'Toleransi'  => ['#FDECD2', '#f5a801ff', 'TL'], // Nuansa Amber hangat (seperti tombol Print)
        'Lambat'     => ['#FFEDD5', '#B92525', 'LB'], // Nuansa Orange lembut
        'Izin'       => ['#DBEAFE', '#2563EB', 'I'],  // Nuansa Blue klasik
        'Sakit'      => ['#EDE9FE', '#6D28D9', 'S'],  // Nuansa Violet lembut
        'Alpa'       => ['#F8E2E2', '#ee0404ff', 'A'],  // Nuansa Merah lembut (seperti tombol Pdf)
        'Bebas'      => ['#E0F2FE', '#0369A1', 'B'],  // Nuansa Sky: bebas absen (Kalender Akademik)
    ];


    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'nama_lengkap', 'status', 'masuk', 'keluar', 'status_in', 'status_out', 'poin', 'keterangan'])

            ->addColumn('action', function ($row) {
                $html = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>
                </div>';

                return Rbac::filterActionHtml($html);
            })

            // Nama, avatar, NISN & kelas seluruhnya dari snapshot saat absen (tidak terpengaruh perubahan data master)
            ->addColumn('nama_lengkap', function ($row) {
                $avatar = $this->studentAvatar($row);
        // return $row->studentSnapshot?->avatar;

                // $avatar = $avatar ? asset('storage/' . $avatar) : asset('dist/images/profile-1.jpg');
                $avatar = $row->studentSnapshot?->student?->avatar_url;

                return '
                    <div class="flex items-center">
                        <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                            <img alt="avatar" src="' . ($avatar) . '">
                        </div>
                        <div class="ml-4 mr-auto">
                            <div class="font-medium">' . e($this->studentName($row)) . '</div>
                            <div class="text-xs font-medium text-slate-500">NISN : ' . e($row->studentSnapshot?->nisn ?? '-') . '</div>
                        </div>
                    </div>';
            })
            ->addColumn('kelas', fn($row) => e($this->className($row)))
            ->addColumn('tanggal', fn($row) => Carbon::parse($row->date)->locale('id')->translatedFormat('d M Y'))
            ->addColumn('status', function ($row) {
                [$bg, $fg] = self::STATUS_STYLES[$row->status] ?? ['#e2e8f0', '#334155'];

                return '<span class="px-2 py-1 rounded text-xs font-medium" style="background:' . $bg . ';color:' . $fg . '">' . e($row->status) . '</span>';
            })
            // ->addColumn('status_in', fn ($row) => $this->statusBadge($row->status_in))
            // ->addColumn('status_out', fn ($row) => $this->statusBadge($row->status_out))
            ->addColumn('masuk', fn($row) => $this->timeStatusBadge($row->check_in, $row->status_in))
            ->addColumn('keluar', fn($row) => $this->timeStatusBadge($row->check_out, $row->status_out))
            ->addColumn('terlambat', fn($row) => $row->late_duration ?: '')
            ->addColumn('lebih_awal', fn($row) => $row->early_leave_duration ?: '')
            ->addColumn('metode', fn($row) => e($row->method ?: '-'))
            ->addColumn('poin', fn($row) => $this->pointBadge($row))
            ->addColumn('keterangan', function ($row) {
                $note = e($row->note ?? '');
                if ($row->documents) {
                    return '<a target="_blank" href="' . e(asset('storage/' . $row->documents)) . '"><i class="fa fa-link"></i> ' . ($note ?: 'Dokumen') . '</a>';
                }

                return $note;
            })

            // FILTER KOLOM (baris filter di header)
            ->filterColumn('nama_lengkap', fn($query, $keyword) => $this->applyNameFilter($query, $keyword))
            ->filterColumn('kelas', fn($query, $keyword) => $this->applyClassFilter($query, $keyword))
            ->filterColumn('status', function($query, $keyword) {
                $query->where('core_attendances.status', $keyword);
                $query->orWhere('core_attendances.status_in', $keyword);
                $query->orWhere('core_attendances.status_out', $keyword);
            })

            // sort_orderING
            ->orderColumn('nama_lengkap', '(SELECT s.name FROM core_attendance_student_snapshots s WHERE s.id = core_attendances.attendance_student_snapshot_id) $1')
            ->orderColumn('kelas', '(SELECT c.name FROM core_attendance_classroom_snapshots c WHERE c.id = core_attendances.attendance_classroom_snapshot_id) $1')
            ->orderColumn('tanggal', 'core_attendances.date $1')
            ->orderColumn('status', 'core_attendances.status $1')
            ->orderColumn('status_in', 'core_attendances.status_in $1')
            ->orderColumn('status_out', 'core_attendances.status_out $1')
            ->orderColumn('masuk', 'core_attendances.check_in $1')
            ->orderColumn('keluar', 'core_attendances.check_out $1')
            ->orderColumn('terlambat', 'core_attendances.late_duration $1')
            ->orderColumn('lebih_awal', 'core_attendances.early_leave_duration $1')
            ->orderColumn('metode', 'core_attendances.method $1')
            ->setRowId('id');
    }

    /** Tanggal tunggal valid (Y-m-d) dari filter "date", atau null bila kosong / tidak valid. */
    protected function singleDate(): ?string
    {
        return $this->periodDate((string) request('date'));
    }

    /** Validasi: format tanggal tunggal; bila dipakai, validasi start/end dilewati karena keduanya diabaikan. */
    protected function assertValidPeriod(): void
    {
        if (request('date')) {
            if (!$this->singleDate()) {
                throw ValidationException::withMessages(['date' => 'Format tanggal tidak valid.']);
            }

            return;
        }

        $this->assertValidRangePeriod();
    }

    /** Tanggal tunggal didahulukan; selain itu memakai aturan periode bawaan. */
    protected function dateRange(): ?array
    {
        $date = $this->singleDate();

        return $date ? [$date, $date] : $this->rangePeriod();
    }

    /** Badge status masuk / keluar: Hadir & On time (hijau), Lambat & Lebih Awal (kuning). */
    protected function statusBadge(?string $value): string
    {
        if (!$value) {
            return '';
        }

        [$bg, $fg] = in_array($value, ['Hadir', 'On time'], true) ? ['#dcfce7', '#166534'] : ['#fef3c7', '#92400e'];

        return '<span class="px-2 py-1 rounded text-xs font-medium" style="background:' . $bg . ';color:' . $fg . '">' . e($value) . '</span>';
    }

    /** Poin absensi (dari transaksi): hijau = prestasi (+), merah = pelanggaran (-). */
    protected function pointBadge($row): string
    {
        $items = $row->pointTransactions->sort_orderBy('source_key');
        if ($items->isEmpty()) {
            return '<span class="text-slate-400">-</span>';
        }

        return $items->map(function ($t) {
            $delta = (int) $t->points_delta;
            [$bg, $fg] = $delta < 0 ? ['#FFE4E6', '#BE123C'] : ['#D1FAE5', '#047857'];
            $label = ($t->source_key === 'check_out' ? 'OUT ' : ($t->source_key === 'check_in' ? 'IN ' : '')) . ($delta > 0 ? '+' : '') . $delta;

            return '<span class="inline-block px-2 py-1 mr-1 rounded text-xs font-medium" title="' . e($t->title) . '" style="background:' . $bg . ';color:' . $fg . '">' . e($label) . '</span>';
        })->implode('');
    }

    protected function timeStatusBadge(?string $time, ?string $status): string
    {
        if (!$time || !$status) {
            return '';
        }
        [$bg, $fg, $icon] = self::STATUS_STYLES[$status] ?? ['#e2e8f0', '#334155', '⏰'];

        return '<div class="px-2 py-2 flex items-center gap-2 rounded-full font-medium" title="' . e($status) . '" style="color:' . $fg . '"> <div class="w-5 h-5 text-center flex items-center justify-center text-xs rounded-full font-medium" style="background:' . $fg . ';color:' . $bg . '">' . $icon . '</div> ' . ($time ? Carbon::parse($time)->format('H:i:s') : '') . '</div>';
    }

    public function query(Attendance $model): QueryBuilder
    {
        $this->assertValidPeriod();

        $query = $model->newQuery()
            ->with(['studentSnapshot', 'classroomSnapshot', 'pointTransactions'])
            ->where('core_attendances.school_institution_id', lembaga()->id)
            // absensi siswa = absensi yang punya snapshot siswa (bukan lewat relasi ke data master)
            ->whereNotNull('core_attendances.attendance_student_snapshot_id');

        // urutan dasar hanya dipakai bila DataTables tidak mengirim order
        if (!request()->has('order')) {
            $query->orderByDesc('core_attendances.date')->orderByDesc('core_attendances.id');
        }

        // filter periode: tahun ajaran, semester, start_date, end_date (sama seperti Ringkasan Absensi)
        $this->periodScope($query);

        // filter kelas pada bar filter
        if ($classId = request('class_id')) {
            $this->applyClassFilter($query, $classId);
        }

        // pencarian bebas: nama / NISN / NIPD / kode kartu RFID (dari snapshot siswa)
        if ($keyword = trim((string) request('keyword'))) {
            $this->applyNameFilter($query, $keyword);
        }

        // filter status pada bar filter
        if (($status = request('attendance_status')) && in_array($status, AttendanceManualServices::FILTER_STATUSES, true)) {
            $query->where(function ($q) use ($status) {
                $q->where('core_attendances.status', $status)
                    ->orWhere('core_attendances.status_in', $status)
                    ->orWhere('core_attendances.status_out', $status);
            });
        }

        return $query;
    }

    /**
     * Cari siswa berdasarkan nama, NISN, NIPD, atau kode kartu (RFID).
     * Hanya mencocokkan snapshot siswa saat absen, sehingga hasil tidak berubah
     * bila data master siswa diubah.
     */
    protected function applyNameFilter($query, $keyword): void
    {
        $like = '%' . addcslashes($keyword, '%_\\') . '%';

        $query->whereHas('studentSnapshot', function ($s) use ($like) {
            $s->where(function ($w) use ($like) {
                $w->where('name', 'ilike', $like)
                    ->orWhere('nisn', 'ilike', $like)
                    ->orWhere('nipd', 'ilike', $like)
                    ->orWhere('code', 'ilike', $like);
            });
        });
    }

    /** Kelas saat absen (snapshot kelas). */
    protected function applyClassFilter($query, $classId): void
    {
        $query->whereHas('classroomSnapshot', fn($c) => $c->where('class_id', $classId));
    }

    protected function studentName($row): string
    {
        return $row->studentSnapshot?->name ?? '-';
    }

    protected function studentAvatar($row): ?string
    {
        return $row->studentSnapshot?->avatar;
    }

    protected function className($row): string
    {
        return $row->classroomSnapshot?->name ?? '-';
    }

    public function html(): HtmlBuilder
    {
        $getColumns = $this->getColumns();
        $parameters = GlobalConfigDatatable::parameters($getColumns);

        return $this->builder()
            ->setTableId('datatable')
            ->columns($getColumns)
            ->minifiedAjax()
            ->ajax([
                'type' => 'GET',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => GlobalConfigDatatable::getInitColumnSearchScript($getColumns),
                'data' => 'function(d) {
                    d.academic_year_id   = $("#input-filter-academic_year_id").val();
                    d.semester_id        = $("#input-filter-semester_id").val();
                    d.class_id           = $("#input-filter-class_id").val();
                    d.attendance_status  = $("#input-filter-status").val();
                    d.date               = $("#input-filter-date").val();
                    d.start_date         = $("#input-filter-start_date").val();
                    d.end_date           = $("#input-filter-end_date").val();
                    d.keyword            = $("#input-filter-keyword").val();
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(3, 'desc')
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        $column[] = Column::computed('action')->exportable(false)->printable(false)->width(60)->addClass('text-center');
        $column[] = Column::make('nama_lengkap')->addClass('p-1')->title('Nama');
        $column[] = Column::make('kelas')->addClass('p-1')->title('Kelas');
        $column[] = Column::make('tanggal')->addClass('p-1 text-center')->title('Tanggal');
        $column[] = Column::make('status')->addClass('p-1 text-center')->title('Kehadiran');
        // $column[] = Column::make('status_in')->addClass('p-1 text-center')->title('STATUS MASUK');
        // $column[] = Column::make('status_out')->addClass('p-1 text-center')->title('STATUS KELUAR');
        $column[] = Column::make('masuk')->addClass('p-1 text-center')->title('Masuk');
        $column[] = Column::make('keluar')->addClass('p-1 text-center')->title('Keluar');
        $column[] = Column::make('terlambat')->addClass('p-1 text-center')->title('Terlambat');
        $column[] = Column::make('lebih_awal')->addClass('p-1 text-center')->title('Lebih Awal');
        $column[] = Column::computed('poin')->exportable(false)->printable(false)->addClass('p-1 text-center')->title('Poin');
        $column[] = Column::make('metode')->addClass('p-1 text-center')->title('Metode');
        $column[] = Column::make('keterangan')->addClass('p-1')->title('Keterangan');

        return $column;
    }

    protected function filename(): string
    {
        return 'Absensi_' . date('YmdHis');
    }
}