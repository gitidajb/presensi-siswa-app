<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Sys\AcademicYear;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AcademicYearDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'status', 'created_at'])
            ->addColumn('action', function ($row) {
                // Tahun ajaran aktif tidak boleh dihapus
                $btnDelete = $row->status === 'Active'
                    ? '<button class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm" disabled title="Tahun ajaran aktif tidak dapat dihapus"><i class="fa fa-trash"></i></button>'
                    : '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>
                ';
                return $data;
            })
            ->addColumn('status', function ($row) {
                return $row->status === 'Active'
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Tidak Aktif</span>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('code', 'sys_academic_years.code $1')
            ->orderColumn('name', 'sys_academic_years.name $1')
            ->orderColumn('status', 'sys_academic_years.status $1')
            ->orderColumn('created_at', 'sys_academic_years.created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(AcademicYear $model): QueryBuilder
    {
        $query = $model->query();

        if ($key = request()->search['value']) {
            $query->where(function ($q) use ($key) {
                $q->where('name', 'ilike', '%' . $key . '%')
                  ->orWhere('code', 'ilike', '%' . $key . '%');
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
            ->orderBy(count($getColumns) - 1, 'desc')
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
            Column::make('name')->title('Tahun Akademik'),
            Column::make('status')->title('Status'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'TahunAkademik_' . date('YmdHis');
    }
}
