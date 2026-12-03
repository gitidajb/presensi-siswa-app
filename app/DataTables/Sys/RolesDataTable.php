<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\MasterUlp;
use App\Models\Sys\Role;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RolesDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'name' ,'created_at'])
            ->addColumn('name', function ($row) {
                return $row->name;
            })
            ->addColumn('action', function ($row) {
                
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                if ($row->is_main) {
                    $btnDelete = '<button disabled title="Data ini tidak dapat dihapus karena sudah digunakan di transaksi lain." class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm"><i class="fa fa-times"></i></button>';
                }

                $btnPermission = $row->is_main
                    ? ''
                    : '<a href="' . route('sys.roles.permissions', $row->id) . '" title="Atur hak akses" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-key"></i></a>';

                return '
                <div class="flex justify-center items-center">
                    ' . $btnPermission . '
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Role $model): QueryBuilder
    {
        $query = $model->newQuery();
        // if (auth()->user()->role->name == 'Administrator' || auth()->user()->role->name == 'ajb') {
        //     $query->where('lembaga_sekolah_id', session('lembaga')['id']);
        // }
        

        if (request()->search) {
            if ($key = request()->search['value']) {
                $query->orWhere('name', 'ilike', '%' . $key . '%');
            }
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
        if (auth()->user()->role_id == 1) {
            $columns[] = Column::computed('action')
                      ->exportable(false)
                      ->printable(false)
                      ->width(110)
                      ->addClass('text-center');
        }

        $columns[] = Column::make('name');
        $columns[] = Column::make('created_at');
        return $columns;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Role_' . date('YmdHis');
    }
}
