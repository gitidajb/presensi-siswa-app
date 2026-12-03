<?php

namespace App\DataTables\Ppdb;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Ppdb\Applicant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ApplicantDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'status'])
            ->addColumn('action', function ($row) {
                return '<div class="flex justify-center items-center">'
                    . '<button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm" title="Detail"><i class="fa fa-eye"></i></button>'
                    . '</div>';
            })
            ->addColumn('jurusan_nama', fn ($row) => $row->jurusan->name ?? '-')
            ->addColumn('schedule_name', fn ($row) => $row->registrationSchedule->name ?? '-')
            ->editColumn('gender', fn ($row) => $row->gender === 'L' ? 'Laki-laki' : 'Perempuan')
            ->editColumn('status', function ($row) {
                $class = match ($row->status) {
                    'verified' => 'text-success',
                    'rejected' => 'text-danger',
                    default => 'text-warning',
                };
                return '<span class="' . $class . ' font-medium">' . e($row->status_label) . '</span>';
            })
            ->editColumn('created_at', fn ($row) => GlobalConfigDatatable::formatCreatedAt($row->created_at))
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                        $q->where('full_name', 'ilike', "%{$key}%")
                            ->orWhere('nik', 'ilike', "%{$key}%")
                            ->orWhere('phone_number', 'ilike', "%{$key}%")
                            ->orWhere('email', 'ilike', "%{$key}%")
                            ->orWhere('previous_school_name', 'ilike', "%{$key}%");
                    });
                }
                if ($status = request('status')) {
                    $query->where('status', $status);
                }
            })
            ->orderColumn('full_name', 'ppdb_applicants.full_name $1')
            ->orderColumn('nik', 'ppdb_applicants.nik $1')
            ->orderColumn('status', 'ppdb_applicants.status $1')
            ->orderColumn('created_at', 'ppdb_applicants.created_at $1')
            ->setRowId('id');
    }

    public function query(Applicant $model): QueryBuilder
    {
        return $model->newQuery()->with(['jurusan', 'registrationSchedule']);
    }

    public function html(): HtmlBuilder
    {
        $columns = $this->getColumns();
        return $this->builder()
            ->setTableId('datatable')
            ->columns($columns)
            ->minifiedAjax()
            ->ajax([
                'type' => 'GET',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => 'function() { $("#loading").addClass("hide"); }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($columns) - 1, 'desc')
            ->parameters(GlobalConfigDatatable::parameters($columns));
    }

    public function getColumns(): array
    {
        return [
            Column::computed('action')->title('Detail')->exportable(false)->printable(false)->width(60)->addClass('text-center'),
            Column::make('status')->title('Status'),
            Column::make('full_name')->title('Nama Lengkap'),
            Column::make('nik')->title('NIK'),
            Column::make('gender')->title('L/P'),
            Column::make('jurusan_nama')->title('Jurusan')->orderable(false),
            Column::make('schedule_name')->title('Gelombang')->orderable(false),
            Column::make('previous_school_name')->title('Asal Sekolah'),
            Column::make('phone_number')->title('No. HP'),
            Column::make('created_at')->title('Tanggal Daftar'),
        ];
    }

    protected function filename(): string
    {
        return 'DataPendaftar_' . date('YmdHis');
    }
}
