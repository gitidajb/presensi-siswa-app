<?php

namespace App\DataTables\Core;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\SpecialSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SpecialScheduleDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'periode', 'slot', 'status'])
            ->addColumn('action', function ($row) {
                $edit = '<a href="' . route('core.special-schedules.edit', $row->id) . '" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2" title="Ubah"><i class="fa fa-edit"></i></a>';
                $del  = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');" title="Hapus"><i class="fa fa-trash"></i></button>';

                return '<div class="flex justify-center items-center">' . $edit . $del . '</div>';
            })
            ->editColumn('name', fn ($row) => e($row->name))
            ->addColumn('periode', function ($row) {
                $range = $row->start_date->isSameDay($row->end_date)
                    ? $row->start_date->format('d/m/Y')
                    : $row->start_date->format('d/m/Y') . ' - ' . $row->end_date->format('d/m/Y');

                return e($range);
            })
            ->addColumn('slot', function ($row) {
                return $row->slots->map(function ($slot) {
                    $jam   = substr($slot->start_time, 0, 5) . ' - ' . substr($slot->end_time, 0, 5);
                    $names = $slot->classes->pluck('name')->implode(', ');

                    return '<div class="mb-1"><span class="font-medium">' . e($jam) . '</span> · <span class="text-slate-500">' . e($names) . '</span></div>';
                })->implode('') ?: '-';
            })
            ->addColumn('status', function ($row) {
                $today = Carbon::today();
                if (!$row->is_active) {
                    return '<span class="text-danger">NONAKTIF</span>';
                }
                if ($row->start_date->lte($today) && $row->end_date->gte($today)) {
                    return '<span class="text-success">BERLANGSUNG</span>';
                }

                return $row->end_date->lt($today)
                    ? '<span class="text-slate-500">SELESAI</span>'
                    : '<span class="text-primary">AKAN DATANG</span>';
            })
            ->addColumn('created_at', fn ($row) => GlobalConfigDatatable::formatCreatedAt($row->created_at))
            ->orderColumn('periode', 'start_date $1')
            ->orderColumn('status', 'is_active $1')
            ->orderColumn('created_at', 'created_at $1')
            ->setRowId('id');
    }

    public function query(SpecialSchedule $model): QueryBuilder
    {
        $query = $model->newQuery()->with(['slots.classes:id,name']);

        if (request()->search && ($key = request()->search['value'])) {
            $query->where(fn ($q) => $q->where('name', 'ilike', '%' . $key . '%')
                ->orWhere('description', 'ilike', '%' . $key . '%'));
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
                'type'       => 'GET',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete'   => 'function() { $("#loading").addClass("hide"); }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        $columns[] = Column::computed('action')->exportable(false)->printable(false)->width(90)->addClass('text-center');
        $columns[] = Column::make('name')->title('Nama');
        $columns[] = Column::computed('periode')->title('Periode');
        $columns[] = Column::computed('slot')->title('Slot Jam & Rombel')->orderable(false);
        $columns[] = Column::computed('status')->title('Status');
        $columns[] = Column::make('created_at')->title('Created At');

        return $columns;
    }

    protected function filename(): string
    {
        return 'JadwalKhusus_' . date('YmdHis');
    }
}
