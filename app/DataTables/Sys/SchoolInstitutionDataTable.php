<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Sys\SchoolInstitution;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SchoolInstitutionDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button disabled title="Data ini tidak dapat dihapus karena sudah digunakan di transaksi lain." class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm"><i class="fa fa-times"></i></button>';

                if ($row->users->count() == 0
                //     && $row->classes->count() == 0
                //     && $row->students->count() == 0
                //     && $row->roles->count() == 0
                //     && $row->id != 1
                    && session()->get('lembaga')->id != $row->id) {
                    $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                }

                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#display-confirmation-modal" onclick="return displayData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2"><i class="fa fa-eye"></i></button>
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })
            ->addColumn('school_level', function ($row) {
                return $row->schoolLevel ? $row->schoolLevel->name : '-';
            })
            
            // FILTER COLUMNS
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(SchoolInstitution $model): QueryBuilder
    {
        $query = $model->newQuery();
        if ($key = request()->search['value']) {
            $query->where(function($query) use ($key) {
                $query->where('name', 'ilike', '%' . $key . '%')
                    ->orWhere('slogan', 'ilike', '%' . $key . '%')
                    ->orWhere('principal_name', 'ilike', '%' . $key . '%')
                    ->orWhere('phone_number', 'ilike', '%' . $key . '%')
                    ->orWhere('email', 'ilike', '%' . $key . '%')
                    ->orWhere('status', 'ilike', '%' . $key . '%')
                    ->orWhereHas('schoolLevel', function($q) use ($key) {
                        $q->where('name', 'ilike', '%' . $key . '%');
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
            ->orderBy(count($getColumns) - 1, 'asc')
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
            Column::make('name')->title('Nama Lembaga'),
            Column::make('slogan'),
            Column::make('school_level')->title('Tingkat Sekolah'),
            Column::make('principal_name')->title('Kepala Sekolah'),
            Column::make('phone_number')->title('No Telp'),
            Column::make('email'),
            Column::make('status'),
            Column::make('created_at')->title('Dibuat Tanggal'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'SchoolInstitutions_' . date('YmdHis');
    }
}
