<?php

namespace App\DataTables\Core;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\AttendanceSchedule;
use App\Models\Core\SpecialSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AttendanceScheduleDataTable extends DataTable
{
    /**
     * Tampilkan jam (H:i); '-' bila hari libur atau jam belum diisi.
     */
    protected function jam($row, string $field): string
    {
        $value = $row->{$field};

        if (!$row->is_active || empty($value) || $value === '00:00:00') {
            return '-';
        }

        return Carbon::parse($value)->format('H:i');
    }

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        // Hari yang tertimpa jadwal khusus aktif (hari ini ke depan), untuk penanda di daftar.
        $special = SpecialSchedule::coveredWeekdays();

        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'status', 'khusus'])
            ->addColumn('action', function ($row) {
                $btn = '<button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm"><i class="fa fa-edit"></i></button>';
                return '<div class="flex justify-center items-center">' . $btn . '</div>';
            })
            ->addColumn('hari', fn($row) => strtoupper($row->day_of_week))
            ->addColumn('toleransi', fn($row) => $this->jam($row, 'tolerance_time'))
            ->addColumn('min_check_in', fn($row) => $this->jam($row, 'min_check_in'))
            ->addColumn('check_in', fn($row) => $this->jam($row, 'start_time'))
            ->addColumn('max_check_in', fn($row) => $this->jam($row, 'max_check_in'))
            ->addColumn('min_check_out', fn($row) => $this->jam($row, 'min_check_out'))
            ->addColumn('check_out', fn($row) => $this->jam($row, 'end_time'))
            ->addColumn('max_check_out', fn($row) => $this->jam($row, 'max_check_out'))
            ->addColumn('status', function ($row) {
                return $row->is_active
                    ? '<span class="text-success">AKTIF</span>'
                    : '<span class="text-danger">LIBUR</span>';
            })
            ->addColumn('khusus', function ($row) use ($special) {
                $info = $special[$row->day_of_week] ?? null;
                if (!$info) {
                    return '-';
                }
                $title = e('Jadwal khusus: ' . implode(', ', $info['names']) . ' - jadwal reguler tidak berlaku bagi rombel yang terdaftar.');
                $label = $info['today'] ? 'KHUSUS HARI INI' : 'ADA JADWAL KHUSUS';
                $cls   = $info['today'] ? 'bg-danger text-white' : 'bg-warning text-slate-900';

                return '<a href="' . route('core.special-schedules') . '" title="' . $title . '" class="px-2 py-1 rounded text-xs font-medium ' . $cls . '">' . $label . '</a>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('hari', 'day_of_week $1')
            ->orderColumn('toleransi', 'tolerance_time $1')
            ->orderColumn('min_check_in', 'min_check_in $1')
            ->orderColumn('check_in', 'start_time $1')
            ->orderColumn('max_check_in', 'max_check_in $1')
            ->orderColumn('min_check_out', 'min_check_out $1')
            ->orderColumn('check_out', 'end_time $1')
            ->orderColumn('max_check_out', 'max_check_out $1')
            ->orderColumn('status', 'is_active $1')
            ->orderColumn('created_at', 'created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(AttendanceSchedule $model): QueryBuilder
    {
        // $this->updateAttendanceSchedule($model);

        $query = $model->query();
        $query->whereHas('scheduleType', function ($query) {
            $query->where('name', 'ABSENSI');
        });
        if (request()->search) {
            if ($key = request()->search['value']) {
                $query->where('day_of_week', 'ilike', '%' . $key . '%');
            }
        }
        return $query->newQuery();
    }

    protected function updateAttendanceSchedule($model)
    {
        $now = now();
        $baseTime = $now->copy();
        $day = $now->locale('id')->dayName;

        $model::where('day_of_week', $day)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->update([

                'min_check_in'   => $baseTime->copy()->addSeconds(20)->format('H:i:s'),
                'start_time'     => $baseTime->copy()->addSeconds(40)->format('H:i:s'),
                'tolerance_time' => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
                'max_check_in'   => $baseTime->copy()->addSeconds(80)->format('H:i:s'),

                // Check Out
                'min_check_out'  => $baseTime->copy()->addSeconds(100)->format('H:i:s'),
                'end_time'       => $baseTime->copy()->addSeconds(120)->format('H:i:s'),
                'max_check_out'  => $baseTime->copy()->addSeconds(140)->format('H:i:s'),

                'updated_at' => $now,
            ]);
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
        $columns[] = Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(60)
            ->addClass('text-center');

        $columns[] = Column::make('hari')->title('Hari');
        $columns[] = Column::make('toleransi')->title('Toleransi');
        $columns[] = Column::make('min_check_in')->title('Min Check In');
        $columns[] = Column::make('check_in')->title('Check In');
        $columns[] = Column::make('max_check_in')->title('Max Check In');
        $columns[] = Column::make('min_check_out')->title('Min Check Out');
        $columns[] = Column::make('check_out')->title('Check Out');
        $columns[] = Column::make('max_check_out')->title('Max Check Out');
        $columns[] = Column::make('status')->title('Status');
        $columns[] = Column::computed('khusus')->title('Jadwal Khusus')->orderable(false)->searchable(false)->addClass('text-center');
        $columns[] = Column::make('created_at')->title('Created At');
        return $columns;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'JadwalAbsensi_' . date('YmdHis');
    }
}
