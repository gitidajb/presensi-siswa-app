<?php

namespace App\DataTables\Std;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Std\Student;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

/**
 * Daftar siswa berstatus "Lulus" (halaman Kelulusan).
 * Tombol detail membuka modal "Detail Kelulusan" (showGraduate()) yang memuat seluruh histori
 * pelanggaran & prestasi, berbeda dengan detail siswa aktif.
 */
class GraduatedStudentDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'nama_lengkap', 'label_status'])
            ->addColumn('action', function ($row) {
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#graduate-detail-modal" onclick="return showGraduate(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2" title="Detail Kelulusan"><i class="fa fa-graduation-cap"></i></button>
                </div>';
            })
            ->addColumn('nama_lengkap', function ($row) {
                $avatar = e(app(\App\Services\Core\ImageUploadService::class)->url($row->avatar));

                return '<div class="flex items-center">
                    <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                        <img alt="Avatar" src="' . $avatar . '">
                    </div>
                    <div class="ml-4 mr-auto">
                        <div class="font-medium">' . e($row->name) . '</div>
                    </div>
                </div>';
            })
            ->addColumn('kelas', function ($row) {
                return $row?->classRoomLatest?->class?->name ?? '-';
            })
            ->addColumn('label_status', function ($row) {
                return '<span class="bg-success text-white p-1 rounded text-xs">' . e($row->status) . '</span>';
            })
            ->addColumn('tahun_lulus', function ($row) {
                Carbon::setLocale('id');

                return $row->graduated_at ? Carbon::parse($row->graduated_at)->translatedFormat('d F Y') : '-';
            })
            ->addColumn('student_code', function ($row) {
                return $row->code ? e($row->code->code) : '-';
            })
            ->addColumn('tetala', function ($row) {
                Carbon::setLocale('id');
                if (!$row->birth_date) {
                    return e($row->birth_place ?? '-');
                }

                return e($row->birth_place ?? '-') . ', ' . Carbon::parse($row->birth_date)->translatedFormat('d F Y');
            })

            // urutan
            ->orderColumn('nama_lengkap', 'std_students.name $1')
            ->orderColumn('kelas', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

                $query->orderByRaw("
                    (
                        SELECT c.name
                        FROM std_student_classrooms sc
                        INNER JOIN std_classes c ON c.id = sc.class_id
                        WHERE sc.student_id = std_students.id
                        AND sc.deleted_at IS NULL
                        ORDER BY sc.id DESC
                        LIMIT 1
                    ) {$direction}
                ");
            })
            ->orderColumn('nipd', 'std_students.nipd $1')
            ->orderColumn('nisn', 'std_students.nisn $1')
            ->orderColumn('tahun_lulus', 'std_students.graduated_at $1')
            ->orderColumn('gender', 'std_students.gender $1')
            ->orderColumn('mobile', 'std_students.mobile $1')

            // pencarian
            ->filterColumn('nama_lengkap', function ($query, $keyword) {
                $query->where('std_students.name', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('kelas', function ($query, $keyword) {
                $query->whereHas('classRoomLatest.class', function ($q) use ($keyword) {
                    $q->where('std_classes.name', 'LIKE', "%{$keyword}%");
                });
            })
            ->filterColumn('tahun_lulus', function ($query, $keyword) {
                $query->whereRaw('CAST(std_students.graduated_at AS TEXT) ILIKE ?', ["%{$keyword}%"]);
            })
            ->filterColumn('student_code', function ($query, $keyword) {
                $query->whereHas('code', function ($q) use ($keyword) {
                    $q->where('code', 'ilike', "%{$keyword}%");
                });
            })
            ->filterColumn('tetala', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('std_students.birth_place', 'ilike', "%{$keyword}%")
                        ->orWhereRaw('CAST(std_students.birth_date AS TEXT) ILIKE ?', ["%{$keyword}%"]);
                });
            })

            ->setRowId('id');
    }

    public function query(Student $model): QueryBuilder
    {
        return $model
            ->newQuery()
            ->with(['code', 'classRoomLatest.class'])
            ->select('std_students.*')
            ->where('std_students.status', 'Lulus');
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
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(5, 'desc') // tahun_lulus, terbaru di atas
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        $column[] = Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(60)
            ->addClass('text-center')
            ->attributes(['data-type' => 'select', 'data-name' => 'action', 'data-label' => 'Action', 'data-value' => GlobalConfigDatatable::lines()]);
        $column[] = Column::make('nama_lengkap')->title('Nama Lengkap')->attributes(['data-type' => 'text', 'data-name' => 'nama_lengkap', 'data-label' => 'Nama Lengkap', 'data-value' => null]);
        $column[] = Column::make('kelas')->title('Kelas Terakhir')->attributes(['data-type' => 'text', 'data-name' => 'kelas', 'data-label' => 'Kelas Terakhir', 'data-value' => null]);
        $column[] = Column::make('nipd')->title('NIS')->attributes(['data-type' => 'text', 'data-name' => 'nipd', 'data-label' => 'NIS', 'data-value' => null]);
        $column[] = Column::make('nisn')->title('NISN')->attributes(['data-type' => 'text', 'data-name' => 'nisn', 'data-label' => 'NISN', 'data-value' => null]);
        $column[] = Column::make('tahun_lulus')->title('Tanggal Lulus')->attributes(['data-type' => 'text', 'data-name' => 'tahun_lulus', 'data-label' => 'Tanggal Lulus', 'data-value' => null]);
        $column[] = Column::make('tetala')->title('Tempat, Tgl Lahir')->orderable(false)->attributes(['data-type' => 'text', 'data-name' => 'tetala', 'data-label' => 'Tempat, Tgl Lahir', 'data-value' => null]);
        $column[] = Column::make('gender')->title('L/P')->attributes(['data-type' => 'text', 'data-name' => 'gender', 'data-label' => 'L/P', 'data-value' => null]);
        $column[] = Column::make('mobile')->title('No. Telp')->attributes(['data-type' => 'text', 'data-name' => 'mobile', 'data-label' => 'No. Telp', 'data-value' => null]);

        return $column;
    }

    protected function filename(): string
    {
        return 'Siswa_Lulus_' . date('YmdHis');
    }
}