<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Sys\Boarding;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class BoardingDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at', 'is_active', 'occupants_count', 'type'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                if ($row->studentBoardings()->exists()) {
                    $btnDelete = '<button title="Tidak dapat dihapus karena sudah terhubung dengan siswa" class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" disabled><i class="fa fa-lock"></i></button>';
                }
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>
                ';
            })
            ->editColumn('type', function ($row) {
                $tone = ['Putra' => 'text-primary', 'Putri' => 'text-pending', 'Campur' => 'text-slate-500'][$row->type] ?? 'text-slate-500';
                return '<span class="font-medium ' . $tone . '">' . e($row->type) . '</span>';
            })
            ->editColumn('capacity', fn($row) => $row->capacity ?: '-')
            ->editColumn('location', fn($row) => e($row->location ?: '-'))
            ->editColumn('supervisor_name', fn($row) => e($row->supervisor_name ?: '-'))
            ->editColumn('occupants_count', function ($row) {
                $count = (int) $row->occupants_count;
                $text  = $row->capacity ? $count . ' / ' . $row->capacity : (string) $count;
                $full  = $row->capacity && $count >= $row->capacity;
                return '<span class="font-medium ' . ($full ? 'text-danger' : '') . '">' . e($text) . '</span>';
            })
            ->editColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Nonaktif</span>';
            })
            ->addColumn('created_at', fn($row) => GlobalConfigDatatable::formatCreatedAt($row->created_at))
            ->orderColumn('created_at', 'created_at $1')
            ->orderColumn('occupants_count', 'occupants_count $1')
            ->setRowId('id');
    }

    public function query(Boarding $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->withCount(['studentBoardings as occupants_count' => fn($q) => $q->active()]);

        if ($key = request()->search['value'] ?? null) {
            $query->where(function ($q) use ($key) {
                $q->where('name', 'ilike', '%' . $key . '%')
                  ->orWhere('code', 'ilike', '%' . $key . '%')
                  ->orWhere('type', 'ilike', '%' . $key . '%')
                  ->orWhere('location', 'ilike', '%' . $key . '%')
                  ->orWhere('supervisor_name', 'ilike', '%' . $key . '%');
            });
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
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(2, 'asc') // nama asrama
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
            Column::make('code')->title('Kode'),
            Column::make('name')->title('Nama Asrama'),
            Column::make('type')->title('Jenis')->addClass('text-center'),
            Column::make('capacity')->title('Kapasitas')->addClass('text-center'),
            Column::make('occupants_count')->title('Penghuni Aktif')->searchable(false)->addClass('text-center'),
            Column::make('supervisor_name')->title('Pembina'),
            Column::make('location')->title('Lokasi'),
            Column::make('is_active')->title('Status')->addClass('text-center'),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'Asrama_' . date('YmdHis');
    }
}
