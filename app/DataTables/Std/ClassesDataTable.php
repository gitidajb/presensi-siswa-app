<?php

namespace App\DataTables\Std;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Std\StdClass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ClassesDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at', 'is_active', 'active_students_count'])
            ->addColumn('action', function ($row) {
                $btnDelete = '';
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                if ($row->classrooms()->exists()) {
                    $btnDelete = '<button title="Tidak dapat dihapus karena sudah terhubung dengan siswa" class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" disabled><i class="fa fa-lock"></i></button>';
                }
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
            })
            ->addColumn('homeroom_teacher', fn($row) => e($row->homeroomTeacher?->name ?? '-'))
            ->editColumn('description', fn($row) => e($row->description ?: '-'))
            ->editColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Nonaktif</span>';
            })
            ->editColumn('active_students_count', function ($row) {
                return '<span class="font-medium">' . (int) $row->active_students_count . '</span>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })
            
            // ORDER COLUMNS
            ->orderColumn('created_at', 'created_at $1')
            ->orderColumn('active_students_count', 'active_students_count $1')
            ->orderColumn('homeroom_teacher', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'DESC' : 'ASC';
                $query->orderByRaw("(SELECT p.name FROM edu_personnels p WHERE p.id = std_classes.personnel_id) {$direction}");
            })
            ->filterColumn('homeroom_teacher', function ($query, $keyword) {
                $query->whereIn('std_classes.personnel_id', function ($q) use ($keyword) {
                    $q->select('id')->from('edu_personnels')->where('name', 'ilike', "%{$keyword}%");
                });
            })

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(StdClass $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->with('homeroomTeacher')
            ->withActiveStudentsCount();

        if ($key = request()->search['value'] ?? null) {
            $query->where(function ($q) use ($key) {
                $q->where('name', 'ilike', '%' . $key . '%')
                  ->orWhere('code', 'ilike', '%' . $key . '%')
                  ->orWhere('description', 'ilike', '%' . $key . '%')
                  ->orWhereIn('personnel_id', function ($sub) use ($key) {
                      $sub->select('id')->from('edu_personnels')->where('name', 'ilike', '%' . $key . '%');
                  });
            });
        }
        return $query;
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
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(2, 'asc') // urutan (sort_order)
            ->parameters($parameters);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center'),
            Column::make('code')->title('Kode'),
            Column::make('sort_order')->title('Urutan')->addClass('text-center'),
            Column::make('name')->title('Nama Kelas'),
            Column::make('homeroom_teacher')->title('Wali Kelas'),
            Column::make('active_students_count')->title('Siswa Aktif (' . $this->activeYearName() . ')')->searchable(false)->addClass('text-center'),
            Column::make('description')->title('Deskripsi'),
            Column::make('is_active')->title('Status')->addClass('text-center'),
            Column::make('created_at'),
        ];
    }

    protected function activeYearName(): string
    {
        return \App\Models\Sys\AcademicYear::where('status', 'Active')->orderByDesc('id')->value('name') ?? 'Tahun Ajaran Aktif';
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Kelas_' . date('YmdHis');
    }
}