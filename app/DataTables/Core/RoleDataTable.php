<?php

namespace App\DataTables\Core;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\Role;
use App\Models\Core\ScheduleType;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RoleDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'is_active'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return edit('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
            })
            ->editColumn('created_at', function ($row) {
                return $row->created_at ? $row->created_at->format('d-m-Y H:i') : '-';
            })
            
            ->editColumn('is_active', function ($row) {
                $badge = $row->is_active ? 'success' : 'danger';
                $status = $row->is_active ? 'Aktif' : 'Tidak Aktif';
                return '<span class="badge-' . $badge . '">' . $status . '</span>';
            })
            ->setRowId('id');
    }

    public function query(Role $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->select(['id', 'code', 'name', 'description', 'is_active', 'created_at']);

        // Filter by name or code
        if (request()->has('nama') && request('nama') != '') {
            $nama = request('nama');
            $query->where(function($q) use ($nama) {
                $q->where('name', 'ilike', '%' . $nama . '%')
                  ->orWhere('code', 'ilike', '%' . $nama . '%');
            });
        }

        // Filter by status
        if (request()->has('status') && request('status') != '') {
            $status = request('status');
            $query->where('is_active', $status);
        }

        return $query;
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
                    d.nama = $("#input-filter-nama").val();
                    d.status = $("#input-filter-status").val();
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(5)
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        // return json_encode([
        //     ['label' => 'Filter Semua', 'value' => ''],
        //     ['label' => 'Inactive', 'value' => 0],
        //     ['label' => 'Active', 'value' => 1],
        // ]);
        $schedulesTypes = ScheduleType::all();
        $arrValue = [];
        $arrValue[] = ['label' => 'Filter Semua', 'value' => ''];
        foreach ($schedulesTypes as $key => $value) {
            $arrValue[] = ['label' => $value->name, 'value' => $value->id];
        }
        $dataValueAbsensi = json_encode($arrValue);

        $column[] = Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(60)
            ->addClass('text-center')->attributes(['data-type' => 'select', 'data-name' => 'action', 'data-label' => 'Action', 'data-value' => GlobalConfigDatatable::lines()]);
        $column[] = Column::make('code')->title('Kode')->attributes(['data-type' => 'text', 'data-name' => 'code', 'data-label' => 'Kode', 'data-value' => null]);
        $column[] = Column::make('name')->title('Nama')->attributes(['data-type' => 'text', 'data-name' => 'name', 'data-label' => 'Nama', 'data-value' => null]);
        $column[] = Column::make('description')->title('Deskripsi')->attributes(['data-type' => 'text', 'data-name' => 'description', 'data-label' => 'Deskripsi', 'data-value' => null]);
        $column[] = Column::make('is_active')->title('Status')->attributes(['data-type' => 'select', 'data-name' => 'is_active', 'data-label' => 'Status', 'data-value' => GlobalConfigDatatable::boolvalue()]);
        $column[] = Column::make('created_at')->title('Tanggal Buat')->attributes(['data-type' => 'date', 'data-name' => 'created_at', 'data-label' => 'Tanggal Buat']);
        
        return $column;
    }

    protected function filename(): string
    {
        return 'Role_' . date('Y-m-d');
    }
}
