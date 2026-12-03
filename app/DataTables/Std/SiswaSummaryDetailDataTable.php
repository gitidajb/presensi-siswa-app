<?php

namespace App\DataTables\Std;

use App\DataTables\Concerns\AttendancePeriodFilter;
use App\DataTables\GlobalConfigDatatable;
use App\Models\Siswa;
use App\Models\Core\Attendance;
use App\Models\Core\Person;
use App\Models\Std\Student;
use App\Support\Rbac;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Crypt;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SiswaSummaryDetailDataTable extends DataTable
{
    use AttendancePeriodFilter;

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'tanggal', 'kelas','nama_lengkap', 'absensi', 'alpa', 'izin' ,'sakit', 'lambat', 'masuk', 'keluar', 'terlambat', 'lebih_awal', 'tepat_waktu' , 'tidak_absen_pulang','keterangan'])
            ->addColumn('tanggal', function($row){
                Carbon::setLocale('id');
                if (!$row) return '';
                // core attendance uses `date`
                return Carbon::parse($row->date)->translatedFormat('l, d F Y');
            })
            ->addColumn('absensi', function($row) {
                // core attendance uses `status`
                // if ($row->status == 'Sakit' || $row->status == 'Izin') return '';
                if ($row->status == 'Hadir' || $row->status == 'Lambat') return '✓';
            })
            ->addColumn('alpa', function($row) {
                if ($row->status == 'Alpa') return '✓';
            })
            ->addColumn('izin', function($row) {
                if ($row->status == 'Izin') return '✓'; 
            })
            ->addColumn('sakit', function($row) {
                if ($row->status == 'Sakit') return '✓';
            })

            ->addColumn('lambat', function($row) {
                if (!$row) return '';
                if ($row->status == 'Lambat') return '✓'; 
            })
            ->addColumn('bebas', function($row) {
                if (!$row) return '';
                if ($row->status == 'Bebas') return '✓'; 
            })
            ->addColumn('masuk', function($row){
                if (!$row) return '';
                if ($row->status == 'Sakit' || $row->status == 'Izin') return '';
                Carbon::setLocale('id');
                if ($row->check_in == null) return '';
                return Carbon::parse($row->check_in)->translatedFormat('H:i:s');
            })
            ->addColumn('keluar', function($row){
                if (!$row) return '';
                if ($row->status == 'Sakit' || $row->status == 'Izin') return '';

                Carbon::setLocale('id');
                if ($row->check_out == null) return '';
                return Carbon::parse($row->check_out)->translatedFormat('H:i:s');
            })
            ->addColumn('terlambat', function($row){
                if (!$row) return '';
                if ($row->status == 'Sakit' || $row->status == 'Izin') return '';

                return $row->late_duration;
            })
            
            ->addColumn('lebih_awal', function($row){
                if (!$row) return '';
                if ($row->status == 'Sakit' || $row->status == 'Izin') return '';

                return $row->early_leave_duration;
            })
            ->addColumn('keterangan', function($row){
                if (!$row) return '';
                if ($row->documents) {
                    return '<a target="_blank" href="'.asset('storage/'.$row->documents).'"><i class="fa fa-link"></i> '.e($row->note).'</a>';
                } else {
                    return $row->note;
                }
            })
            
            ->addColumn('action', function ($row) {
                $html = '
                <div class="flex justify-center items-center">
                    <button type="button" data-tw-toggle="modal" data-tw-target="#koreksi-confirmation-modal" onclick="return koreksiData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm" title="Koreksi"><i class="fa fa-pen"></i></button>
                </div>';

                return Rbac::filterActionHtml($html);
            })

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Attendance $model): QueryBuilder
    {
        $siswaId = Crypt::decrypt(request()->route('id'));

        // Absensi siswa ini ditemukan lewat snapshot siswa (core_attendance_student_snapshots.student_id)
        $query = $model->newQuery()
            ->where('core_attendances.school_institution_id', lembaga()->id)
            ->whereHas('studentSnapshot', fn ($q) => $q->where('student_id', $siswaId))
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc');

        // periode: academic_year_id, semester_id, start_date, end_date (dibawa dari halaman summary)
        $this->periodScope($query);

        // if (auth()->user()->role->name == 'Administrator' || auth()->user()->role->name == 'ajb') {
        //     $query->where('school_institution_id', session('lembaga')['id']);
        // }

        return $query;
    }

    /**
     * Identitas siswa untuk header halaman detail, diambil dari snapshot (siswa & kelas) pada
     * absensi terakhir di periode terpilih; bila periode itu kosong, absensi terakhir siswa.
     * Data master siswa/kelas tidak dipakai, sehingga perubahannya tidak memengaruhi riwayat.
     */
    public function studentHeader(int $siswaId): ?object
    {
        $base = fn () => Attendance::query()
            ->with(['studentSnapshot', 'classroomSnapshot'])
            ->where('core_attendances.school_institution_id', lembaga()->id)
            ->whereHas('studentSnapshot', fn ($q) => $q->where('student_id', $siswaId))
            ->orderByDesc('core_attendances.date')
            ->orderByDesc('core_attendances.id');

        $latest = $this->periodScope($base())->first() ?? $base()->first();

        if (!$latest || !$latest->studentSnapshot) {
            return null;
        }

        return (object) [
            'id'         => $siswaId,
            'name'       => $latest->studentSnapshot->name,
            'nisn'       => $latest->studentSnapshot->nisn,
            'nipd'       => $latest->studentSnapshot->nipd,
            'class_name' => $latest->classroomSnapshot?->name,
        ];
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
                'data' => 'function(d) {
                    var p = new URLSearchParams(window.location.search);
                    ["academic_year_id", "semester_id", "start_date", "end_date"].forEach(function(k) {
                        if (p.get(k)) { d[k] = p.get(k); }
                    });
                    d.nama_lengkap = $("#input-filter-nama_lengkap").val();
                    d.class_id     = $("#input-filter-kelas_id").val();
                    d.tanggal      = $("#input-filter-tanggal").val();
                }',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete'   => 'function() { $("#loading").addClass("hide"); }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    
    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        if (Rbac::can('edit')) {
            $column[] = Column::make('action')->title('KOREKSI')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        }
        $column[] = Column::make('tanggal')->title('TANGGAL')->searchable(false)->orderable(false)->addClass('td-name border py-5');
        // $column[] = Column::make('nama_lengkap')->title('NAMA')->searchable(false)->orderable(false)->addClass('td-name border py-5');
        // $column[] = Column::make('kelas')->title('KLS')->searchable(false)->orderable(false)->addClass('border py-5');
        $column[] = Column::make('absensi')->title('H')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('alpa')->title('A')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('izin')->title('I')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('sakit')->title('S')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('lambat')->title('L')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('bebas')->title('B')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        $column[] = Column::make('masuk')->title('MASUK')->searchable(false)->orderable(false)->addClass('border py-5 text-center'); 
        $column[] = Column::make('keluar')->title('KELUAR')->searchable(false)->orderable(false)->addClass('border py-5 text-center'); 
        $column[] = Column::make('terlambat')->title('KETERLAMBAT')->searchable(false)->orderable(false)->addClass('border py-5 text-center'); 
        $column[] = Column::make('lebih_awal')->title('LEBIH AWAL')->searchable(false)->orderable(false)->addClass('border py-5 text-center'); 
        $column[] = Column::make('keterangan')->title('KETERANGAN')->searchable(false)->orderable(false)->addClass('border py-5 text-center');
        
        // $column[] = Column::make('lebih_awal')->title('PC')->searchable(false)->orderable(false)->addClass('border text-center');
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