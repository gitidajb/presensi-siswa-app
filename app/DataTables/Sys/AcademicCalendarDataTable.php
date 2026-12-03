<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Sys\AcademicCalendar;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AcademicCalendarDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'is_attendance_exempt', 'classes', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>
                ';
            })
            ->editColumn('start_date', fn ($row) => $row->start_date?->translatedFormat('d M Y'))
            ->editColumn('end_date', fn ($row) => $row->end_date?->translatedFormat('d M Y'))
            ->addColumn('is_attendance_exempt', function ($row) {
                return $row->is_attendance_exempt
                    ? '<span class="text-success font-medium">Bebas Absen</span>'
                    : '<span class="text-slate-500">-</span>';
            })
            ->addColumn('classes', function ($row) {
                if ($row->classes->isEmpty()) {
                    return '<span class="text-slate-500">Semua Kelas</span>';
                }
                return $row->classes
                    ->map(fn ($c) => '<span class="inline-block px-2 py-1 mr-1 mb-1 rounded bg-slate-100 text-xs">' . e($c->name) . '</span>')
                    ->implode('');
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('name', 'sys_academic_calendars.name $1')
            ->orderColumn('start_date', 'sys_academic_calendars.start_date $1')
            ->orderColumn('end_date', 'sys_academic_calendars.end_date $1')
            ->orderColumn('is_attendance_exempt', 'sys_academic_calendars.is_attendance_exempt $1')
            ->orderColumn('created_at', 'sys_academic_calendars.created_at $1')

            ->setRowId('id');
    }

    public function query(AcademicCalendar $model): QueryBuilder
    {
        $query = $model->query()->with('classes');

        if ($key = request()->search['value']) {
            $query->where(function ($q) use ($key) {
                $q->where('name', 'ilike', '%' . $key . '%')
                  ->orWhere('description', 'ilike', '%' . $key . '%');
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
            ->orderBy(2, 'desc') // urut tanggal mulai terbaru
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
            Column::make('name')->title('Nama Kegiatan'),
            Column::make('start_date')->title('Tanggal Mulai'),
            Column::make('end_date')->title('Tanggal Selesai'),
            Column::make('is_attendance_exempt')->title('Absensi'),
            Column::make('classes')->title('Kelas')->orderable(false)->searchable(false),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'KalenderAkademik_' . date('YmdHis');
    }
}
