<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\SessionTime;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SessionTimeDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action'])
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
            ->setRowId('id');
    }

    public function query(SessionTime $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->select(['id', 'time_period', 'start_time', 'end_time', 'description', 'created_at']);

        // Filter by time_period
        if (request()->has('periode') && request('periode') != '') {
            $periode = request('periode');
            $query->whereRaw('CAST(time_period AS TEXT) ILIKE ?', ['%' . $periode . '%']);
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
                    d.periode = $("#input-filter-periode").val();
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(1, 'asc')
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        $column[] = Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(60)
            ->addClass('text-center')->attributes(['data-type' => 'select', 'data-name' => 'action', 'data-label' => 'Action', 'data-value' => GlobalConfigDatatable::lines()]);
        $column[] = Column::make('time_period')->title('Periode')->attributes(['data-type' => 'text', 'data-name' => 'time_period', 'data-label' => 'Periode', 'data-value' => null]);
        $column[] = Column::make('start_time')->title('Jam Mulai')->attributes(['data-type' => 'text', 'data-name' => 'start_time', 'data-label' => 'Jam Mulai', 'data-value' => null]);
        $column[] = Column::make('end_time')->title('Jam Selesai')->attributes(['data-type' => 'text', 'data-name' => 'end_time', 'data-label' => 'Jam Selesai', 'data-value' => null]);
        $column[] = Column::make('description')->title('Deskripsi')->attributes(['data-type' => 'text', 'data-name' => 'description', 'data-label' => 'Deskripsi', 'data-value' => null]);
        $column[] = Column::make('created_at')->title('Tanggal Buat')->attributes(['data-type' => 'date', 'data-name' => 'created_at', 'data-label' => 'Tanggal Buat']);
        
        return $column;
    }

    protected function filename(): string
    {
        return 'SessionTime_' . date('Y-m-d');
    }
}
