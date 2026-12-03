<?php

namespace App\DataTables\Ppdb;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Ppdb\RegistrationSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RegistrationScheduleDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'status'])
            ->addColumn('action', function ($row) {
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->editColumn('start_date', function ($row) {
                return Carbon::parse($row->start_date)->locale('id')->translatedFormat('d F Y');
            })
            ->editColumn('end_date', function ($row) {
                return Carbon::parse($row->end_date)->locale('id')->translatedFormat('d F Y');
            })
            ->editColumn('quota', function ($row) {
                return $row->quota > 0 ? number_format($row->quota, 0, ',', '.') : 'Tanpa batas';
            })
            ->editColumn('status', function ($row) {
                $class = match ($row->status) {
                    RegistrationSchedule::STATUS_OPEN   => 'text-success',
                    RegistrationSchedule::STATUS_CLOSED => 'text-danger',
                    default                             => 'text-slate-500',
                };
                return '<span class="' . $class . ' font-medium">' . e($row->status_label) . '</span>';
            })

            // Pencarian; menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                        $q->orWhere('name', 'ilike', '%' . $key . '%');
                        $q->orWhere('description', 'ilike', '%' . $key . '%');
                        $q->orWhere('status', 'ilike', '%' . $key . '%');
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('name', 'ppdb_registration_schedules.name $1')
            ->orderColumn('start_date', 'ppdb_registration_schedules.start_date $1')
            ->orderColumn('end_date', 'ppdb_registration_schedules.end_date $1')
            ->orderColumn('quota', 'ppdb_registration_schedules.quota $1')
            ->orderColumn('status', 'ppdb_registration_schedules.status $1')
            ->orderColumn('created_at', 'ppdb_registration_schedules.created_at $1')

            ->setRowId('id');
    }

    public function query(RegistrationSchedule $model): QueryBuilder
    {
        return $model->query();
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
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center'),
            Column::make('name')->title('Nama Jadwal'),
            Column::make('start_date')->title('Tanggal Mulai'),
            Column::make('end_date')->title('Tanggal Selesai'),
            Column::make('quota')->title('Kuota'),
            Column::make('status')->title('Status'),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'JadwalPendaftaran_' . date('YmdHis');
    }
}
