<?php

namespace App\DataTables\Std;

use App\DataTables\Concerns\AttendancePeriodFilter;
use App\DataTables\GlobalConfigDatatable;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SiswaSummaryDataTable extends DataTable
{
    use AttendancePeriodFilter;

    /**
        * Build the DataTable class.
        *
        * @param QueryBuilder $query Results from query() method.
        */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $table = (new EloquentDataTable($query))
            ->rawColumns(['nama_lengkap'])
            ->addColumn('kelas', function($row) {
                // kelas pada absensi terakhir di periode terpilih (snapshot kelas)
                return e($this->latestAttendance($row)?->classroomSnapshot?->name ?? '');
            })
            ->addColumn('absensi', function($row) {
                $hadir = $row->attendances->where('status', 'Hadir')->count();
                $lambat = $row->attendances->where('status', 'Lambat')->count();
                $count = $hadir + $lambat;
                return $count ?: '';
            })
            ->addColumn('alpa', function($row) {
                $count = $row->attendances->where('status', 'Alpa')->count();
                return $count ?: '';
            })
            ->addColumn('izin', function($row) {
                $count = $row->attendances->where('status', 'Izin')->count();
                return $count ?: '';
            })
            ->addColumn('sakit', function($row) {
                $count = $row->attendances->where('status', 'Sakit')->count();
                return $count ?: '';
            })
            ->addColumn('lambat', function($row) {
                $count = $row->attendances->where('status', 'Lambat')->count();
                return $count ?: '';
            })
            ->addColumn('bebas', function($row) {
                $count = $row->attendances->where('status', 'Bebas')->count();
                return $count ?: '';
            })
            ->addColumn('tepat_waktu', function($row) {
                $count = $row->attendances->where('status', 'Hadir')->count();
                return $count ?: '';
            })
            ->addColumn('total_jam_terlambat', function($row) {
                $items = $row->attendances->where('status', 'Lambat');
                $totalSeconds = 0;
                foreach ($items as $item) {
                    if (empty($item->late_duration)) continue;
                    [$h,$m,$s] = array_pad(explode(':', $item->late_duration), 3, 0);
                    $totalSeconds += intval($h) * 3600 + intval($m) * 60 + intval($s);
                }
                if ($totalSeconds === 0) return '';
                $hours = floor($totalSeconds / 3600);
                $minutes = floor(($totalSeconds % 3600) / 60);
                $seconds = $totalSeconds % 60;
                return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
            })
            ->addColumn('tidak_absen_pulang', function($row) {
                $tap = $row->attendances->where('status', 'Hadir')->whereNull('check_out')->count();
                return $tap > 0 ? $tap : '';
                $noCheckout = $row->attendances->whereNull('check_out')->count();
                $count = $noCheckout - $hadir;
                return $count > 0 ? $count : '';
                $sakit = $row->attendances->where('status', 'Sakit')->count();
                $izin = $row->attendances->where('status', 'Izin')->count();
                $noCheckout = $row->attendances->whereNull('check_out')->count();
                $count = $noCheckout - $sakit - $izin;
                return $count > 0 ? $count : '';
            })
            ->addColumn('lebih_awal', function($row) {
                $count = $row->attendances->whereNotNull('early_leave_duration')->count();
                return $count ?: '';
            })
            ->addColumn('total_jam_lebih_awal', function($row) {
                $items = $row->attendances->whereNotNull('early_leave_duration');
                $totalSeconds = 0;
                foreach ($items as $item) {
                    if (empty($item->early_leave_duration)) continue;
                    [$h,$m,$s] = array_pad(explode(':', $item->early_leave_duration), 3, 0);
                    $totalSeconds += intval($h) * 3600 + intval($m) * 60 + intval($s);
                }
                if ($totalSeconds === 0) return '';
                $hours = floor($totalSeconds / 3600);
                $minutes = floor(($totalSeconds % 3600) / 60);
                $seconds = $totalSeconds % 60;
                return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
            })
            ->addColumn('nama_lengkap', function ($row) {
                // nama & avatar dari snapshot siswa pada absensi terakhir di periode (bukan data master)
                $snap = $this->latestAttendance($row)?->studentSnapshot;
                // $avatar = $snap?->avatar ? asset('storage/'.$snap->avatar) : asset('dist/images/profile-1.jpg');
                $avatar = e(app(\App\Services\Core\ImageUploadService::class)->url($row->avatar));

                $name = e($snap?->name ?? '-');
                $link = route('summary', ['id' => Crypt::encrypt($row->id)] + array_filter(request()->only(['academic_year_id', 'semester_id', 'start_date', 'end_date'])));
                $html = '<div class="flex items-center">';
                $html .= '<a class="mr-2" href="'.$link.'">';
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt-text"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M14 8H8"/><path d="M16 12H8"/><path d="M13 16H8"/></svg>';
                $html .= '</a>';
                $html .= '<div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">';
                $html .= '<img alt="avatar" src="'.$avatar.'">';
                $html .= '</div>';
                $html .= '<div class="ml-4 mr-auto">';
                $html .= '<div class="font-medium">'.$name.'</div>';
                $html .= '</div>';
                $html .= '</div>';
                return $html;
            })
            ->addColumn('created_at', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->created_at)->translatedFormat('01 F Y') . ' - ' . Carbon::parse($row->created_at)->translatedFormat('d F Y');
            })

            // filter nama lengkap
            ->filterColumn('nama_lengkap', function ($query, $keyword) {
                $this->applyStudentSnapshotFilter($query, '%' . addcslashes($keyword, '%_\\') . '%');
            })

            // filter kelas (kolom): kelas pada snapshot absensi periode ini
            ->filterColumn('kelas', fn ($query, $keyword) => $this->applyClassFilter($query, $keyword))

            ->filterColumn('absensi', fn ($query, $keyword) => $this->countFilter($query, 'absensi_count', fn ($q) => $q->whereIn('core_attendances.status', ['Hadir', 'Lambat']), $keyword))
            ->filterColumn('alpa', fn ($query, $keyword) => $this->countFilter($query, 'alpa_count', fn ($q) => $q->where('core_attendances.status', 'Alpa'), $keyword))
            ->filterColumn('izin', fn ($query, $keyword) => $this->countFilter($query, 'izin_count', fn ($q) => $q->where('core_attendances.status', 'Izin'), $keyword))
            ->filterColumn('sakit', fn ($query, $keyword) => $this->countFilter($query, 'sakit_count', fn ($q) => $q->where('core_attendances.status', 'Sakit'), $keyword))
            ->filterColumn('lambat', fn ($query, $keyword) => $this->countFilter($query, 'lambat_count', fn ($q) => $q->where('core_attendances.status', 'Lambat'), $keyword))
            ->filterColumn('tepat_waktu', fn ($query, $keyword) => $this->countFilter($query, 'hadir_count', fn ($q) => $q->where('core_attendances.status', 'Hadir'), $keyword))
            ->filterColumn('lebih_awal', fn ($query, $keyword) => $this->countFilter($query, 'lebih_awal_count', fn ($q) => $q->whereNotNull('core_attendances.early_leave_duration'), $keyword))
            ->filterColumn('tidak_absen_pulang', fn ($query, $keyword) => $this->countFilter(
                $query,
                'tap_count',
                fn ($q) => $q->whereNull('core_attendances.check_out')->whereNotIn('core_attendances.status', ['Sakit', 'Izin']),
                $keyword,
                '>='
            ))

            ->filterColumn('total_jam_terlambat', fn ($query, $keyword) => $this->durationFilter($query, 'late_duration', $keyword, 'Lambat'))
            ->filterColumn('total_jam_lebih_awal', fn ($query, $keyword) => $this->durationFilter($query, 'early_leave_duration', $keyword))

            // sort_ordering: nama & kelas langsung; kolom hitungan lewat subquery snapshot; kolom total jam lewat SUM durasi
            ->orderColumn('nama_lengkap', fn ($query, $order) => $query->orderBy($this->latestSnapshotSub('core_attendance_student_snapshots', 'attendance_student_snapshot_id', 'name'), $order))
            ->orderColumn('kelas', fn ($query, $order) => $this->orderByLatestClass($query, $order))
            ->orderColumn('total_jam_terlambat', fn ($query, $order) => $this->durationOrder($query, 'late_duration', $order, 'Lambat'))
            ->orderColumn('total_jam_lebih_awal', fn ($query, $order) => $this->durationOrder($query, 'early_leave_duration', $order))
            ->setRowId('id');

        foreach ($this->countColumns() as $column => $constraint) {
            $table->orderColumn($column, fn ($query, $order) => $this->countOrder($query, 'ord_' . $column, $constraint, $order));
        }

        return $table;
    }

    /** Kolom hitungan yang bisa diurutkan: kolom => batasan query absensi. */
    protected function countColumns(): array
    {
        return [
            'absensi'            => fn ($q) => $q->whereIn('core_attendances.status', ['Hadir', 'Lambat']),
            'alpa'               => fn ($q) => $q->where('core_attendances.status', 'Alpa'),
            'izin'               => fn ($q) => $q->where('core_attendances.status', 'Izin'),
            'sakit'              => fn ($q) => $q->where('core_attendances.status', 'Sakit'),
            'lambat'             => fn ($q) => $q->where('core_attendances.status', 'Lambat'),
            'tepat_waktu'        => fn ($q) => $q->where('core_attendances.status', 'Hadir'),
            'lebih_awal'       => fn ($q) => $q->whereNotNull('core_attendances.early_leave_duration'),
            'tidak_absen_pulang' => fn ($q) => $q->whereNull('core_attendances.check_out')->whereNotIn('core_attendances.status', ['Sakit', 'Izin']),
        ];
    }

    /** Urutkan berdasarkan jumlah absensi (periode terpilih); seri diurutkan menurut nama. */
    protected function countOrder($query, string $alias, callable $constraint, $order)
    {
        $query->withCount(['attendances as ' . $alias => function ($q) use ($constraint) {
            $this->periodScope($q);
            $constraint($q);
        }])->orderBy($alias, $order)->orderBy($this->latestSnapshotSub('core_attendance_student_snapshots', 'attendance_student_snapshot_id', 'name'));
    }

    /** Urutkan berdasarkan total durasi (detik) absensi siswa pada periode terpilih. */
    protected function durationOrder($query, string $column, $order, ?string $status = null)
    {
        $sum = DB::table('core_attendances as a')
            ->join('core_attendance_student_snapshots as s', 's.id', '=', 'a.attendance_student_snapshot_id')
            ->whereColumn('s.student_id', 'std_students.id')
            ->whereNull('a.deleted_at')
            ->when($this->dateRange(), fn ($q, $range) => $q->whereBetween('a.date', $range))
            ->when(request('academic_year_id'), fn ($q, $yearId) => $q
                ->join('core_attendance_academic_year_snapshots as y', 'y.id', '=', 'a.attendance_academic_year_snapshot_id')
                ->where('y.academic_year_id', $yearId))
            ->when(request('semester_id'), fn ($q, $semesterId) => $q
                ->join('core_attendance_semester_snapshots as sm', 'sm.id', '=', 'a.attendance_semester_snapshot_id')
                ->where('sm.semester_id', $semesterId))
            ->when($status, fn ($q) => $q->where('a.status', $status))
            ->whereNotNull('a.' . $column)
            ->selectRaw('COALESCE(SUM(EXTRACT(EPOCH FROM a.' . $column . ')), 0)');

        $query->orderBy($sum, $order)->orderBy($this->latestSnapshotSub('core_attendance_student_snapshots', 'attendance_student_snapshot_id', 'name'));
    }

    /** Absensi terakhir siswa pada periode terpilih (relasi attendances sudah dibatasi periode). */
    protected function latestAttendance($row)
    {
        return $row->attendances->sort_orderByDesc(fn ($a) => sprintf('%s-%010d', $a->date, $a->id))->first();
    }

    /**
     * Subquery nilai snapshot terbaru siswa pada periode terpilih (mis. nama siswa, nama kelas).
     * $table = tabel snapshot, $fk = kolom snapshot di core_attendances.
     */
    protected function latestSnapshotSub(string $table, string $fk, string $column)
    {
        return DB::table('core_attendances as a')
            ->join('core_attendance_student_snapshots as s', 's.id', '=', 'a.attendance_student_snapshot_id')
            ->join($table . ' as x', 'x.id', '=', 'a.' . $fk)
            ->whereColumn('s.student_id', 'std_students.id')
            ->whereNull('a.deleted_at')
            ->when($this->dateRange(), fn ($q, $range) => $q->whereBetween('a.date', $range))
            ->when(request('academic_year_id'), fn ($q, $yearId) => $q
                ->join('core_attendance_academic_year_snapshots as y', 'y.id', '=', 'a.attendance_academic_year_snapshot_id')
                ->where('y.academic_year_id', $yearId))
            ->when(request('semester_id'), fn ($q, $semesterId) => $q
                ->join('core_attendance_semester_snapshots as sm', 'sm.id', '=', 'a.attendance_semester_snapshot_id')
                ->where('sm.semester_id', $semesterId))
            ->orderByDesc('a.date')
            ->orderByDesc('a.id')
            ->limit(1)
            ->select('x.' . $column);
    }

    /** Urutkan berdasarkan nama kelas pada snapshot kelas terbaru, lalu nama siswa (snapshot). */
    protected function orderByLatestClass($query, string $order)
    {
        $order = strtolower($order) === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($this->latestSnapshotSub('core_attendance_classroom_snapshots', 'attendance_classroom_snapshot_id', 'name'), $order)
            ->orderBy($this->latestSnapshotSub('core_attendance_student_snapshots', 'attendance_student_snapshot_id', 'name'));
    }

    /** Cari nama, NISN, NIPD, atau kode kartu (RFID) pada snapshot siswa di periode terpilih. */
    protected function applyStudentSnapshotFilter($query, string $like)
    {
        $query->whereHas('attendances', function ($a) use ($like) {
            $this->periodScope($a)->where(function ($w) use ($like) {
                $w->where('core_attendance_student_snapshots.name', 'ilike', $like)
                  ->orWhere('core_attendance_student_snapshots.nisn', 'ilike', $like)
                  ->orWhere('core_attendance_student_snapshots.nipd', 'ilike', $like)
                  ->orWhere('core_attendance_student_snapshots.code', 'ilike', $like);
            });
        });
    }

    /** Filter kelas: hanya berdasarkan snapshot kelas pada absensi di periode terpilih. */
    protected function applyClassFilter($query, $classId)
    {
        $query->whereHas('attendances', function ($a) use ($classId) {
            $this->periodScope($a)->whereHas('classroomSnapshot', fn ($c) => $c->where('class_id', $classId));
        });
    }

    /** Filter kolom hitungan: jumlah absensi (sesuai $constraint) bulan ini $operator $keyword. */
    protected function countFilter($query, string $alias, callable $constraint, $keyword, string $operator = '=')
    {
        $query->withCount(['attendances as ' . $alias => function ($q) use ($constraint) {
            $this->periodScope($q);
            $constraint($q);
        }])->having($alias, $operator, $keyword);
    }

    /** Filter total durasi (jam, atau format H:i:s) >= keyword, dihitung lewat snapshot siswa. */
    protected function durationFilter($query, string $column, $keyword, ?string $status = null)
    {
        $seconds = is_numeric($keyword)
            ? $keyword * 3600
            : strtotime($keyword) - strtotime('00:00:00');

        $query->whereIn('std_students.id', function ($sub) use ($column, $seconds, $status) {
            $sub->select('s.student_id')
                ->from('core_attendances as a')
                ->join('core_attendance_student_snapshots as s', 's.id', '=', 'a.attendance_student_snapshot_id')
                ->whereNull('a.deleted_at')
                ->when($this->dateRange(), fn ($q, $range) => $q->whereBetween('a.date', $range))
                ->when(request('academic_year_id'), fn ($q, $yearId) => $q
                    ->join('core_attendance_academic_year_snapshots as y', 'y.id', '=', 'a.attendance_academic_year_snapshot_id')
                    ->where('y.academic_year_id', $yearId))
                ->when(request('semester_id'), fn ($q, $semesterId) => $q
                    ->join('core_attendance_semester_snapshots as sm', 'sm.id', '=', 'a.attendance_semester_snapshot_id')
                    ->where('sm.semester_id', $semesterId))
                ->when($status, fn ($q) => $q->where('a.status', $status))
                ->whereNotNull('a.' . $column)
                ->groupBy('s.student_id')
                ->havingRaw('SUM(EXTRACT(EPOCH FROM a.' . $column . ')) >= ?', [$seconds]);
        });
    }

    /**
        * Get the query source of dataTable.
        */
    public function query(Student $model): QueryBuilder
    {
        $this->assertValidPeriod();

        // Daftar siswa = siswa yang punya absensi (snapshot) pada periode terpilih.
        // Status/nama/kelas di data master tidak ikut menentukan hasil.
        $query = $model->newQuery()->whereHas('attendances', function ($a) {
            $this->periodScope($a)->where('core_attendances.school_institution_id', lembaga()->id);
        });

        // urutan dasar hanya dipakai bila DataTables tidak mengirim order (default tabel: kelas A-Z)
        if (!request()->has('order')) {
            $this->orderByLatestClass($query, 'asc');
        }

        if ($classId = request('class_id')) {
            $this->applyClassFilter($query, $classId);
        }
        // pencarian siswa pada bar filter: nama, NISN, NIPD, atau kode kartu (dari snapshot siswa)
        if ($keyword = trim((string) request('keyword'))) {
            $this->applyStudentSnapshotFilter($query, '%' . addcslashes($keyword, '%_\\') . '%');
        }
        $query->with(['attendances' => function ($q) {
            // absensi dihubungkan lewat snapshot siswa; nama, avatar & kelas dari snapshot-nya
            $this->periodScope($q)->with(['studentSnapshot', 'classroomSnapshot']);
        }]);
        return $query->newQuery();
    }

    /**
    * Optional method if you want to use the html builder.
    */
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
                    d.academic_year_id = $("#input-filter-academic_year_id").val();
                    d.semester_id      = $("#input-filter-semester_id").val();
                    d.class_id         = $("#input-filter-class_id").val();
                    d.keyword          = $("#input-filter-keyword").val();
                    d.start_date       = $("#input-filter-start_date").val();
                    d.end_date         = $("#input-filter-end_date").val();
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(1, 'asc')
            ->parameters($parameters);
    }

    /**
        * Get the dataTable columns definition.
        */
    public function getColumns(): array
    {
        $column[] = Column::make('nama_lengkap')->addClass('p-1')->title('NAMA');
        // ->attributes(['data-type' => 'text', 'data-name' => 'nama_lengkap', 'data-label' => 'Nama Lengkap', 'data-value' => null]);
        $column[] = Column::make('kelas')->addClass('p-1')->title('KLS');
        // ->attributes(['data-type' => 'select', 'data-name' => 'kelas', 'data-label' => 'Kelas', 'data-value' => GlobalConfigDatatable::getByDb(StdClass::query(), 'name', 'id')]);
        $column[] = Column::make('absensi')->addClass('p-1')->title('H')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'absensi', 'data-label' => 'Absensi', 'data-value' => null]);
        $column[] = Column::make('alpa')->addClass('p-1')->title('A')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'alpa', 'data-label' => 'Alpa', 'data-value' => null]);
        $column[] = Column::make('izin')->addClass('p-1')->title('I')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'izin', 'data-label' => 'Izin', 'data-value' => null]);
        $column[] = Column::make('sakit')->addClass('p-1')->title('S')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'sakit', 'data-label' => 'Sakit', 'data-value' => null]);
        $column[] = Column::make('lambat')->addClass('p-1')->title('L')->addClass('p-1 text-center');
        $column[] = Column::make('bebas')->addClass('p-1')->title('B')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'lambat', 'data-label' => 'Lambat', 'data-value' => null]);
        $column[] = Column::make('lebih_awal')->title('LA')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'lebih_awal', 'data-label' => 'Lebih Awal', 'data-value' => null]);
        $column[] = Column::make('tepat_waktu')->title('TW')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'tepat_waktu', 'data-label' => 'Tepat Waktu', 'data-value' => null]);
        $column[] = Column::make('tidak_absen_pulang')->title('TAP')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'number', 'data-name' => 'tidak_absen_pulang', 'data-label' => 'Tidak Absen Pulang', 'data-value' => null]);
        $column[] = Column::make('total_jam_terlambat')->title('TJT')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'time', 'data-name' => 'total_jam_terlambat', 'data-label' => 'Total Jam Terlambat', 'data-value' => null]);
        $column[] = Column::make('total_jam_lebih_awal')->title('TJLA')->addClass('p-1 text-center');
        // ->attributes(['data-type' => 'time', 'data-name' => 'total_jam_lebih_awal', 'data-label' => 'Total Jam Lebih Awal', 'data-value' => null]);
        return $column;
    }

    /**
        * Get the filename for export.
        */
    protected function filename(): string
    {
        return 'Siswa_' . date('YmdHis');
    }
}