<?php

namespace App\DataTables\Core;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\AttendanceAutomatic;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Str;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AttendanceAutomaticDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'status', 'period', 'active_days', 'is_active', 'total_students', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2" title="Detail"><i class="fa fa-eye"></i></button>
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>
                ';
            })
            ->editColumn('description', fn ($row) => Str::limit($row->description, 80) ?: '-')
            ->editColumn('status', function ($row) {
                $status = $row->status ?: 'Hadir';
                $color  = match ($status) {
                    'Hadir'  => 'text-success',
                    'Izin'   => 'text-warning',
                    'Lambat' => 'text-danger',
                    default  => 'text-primary', // Bebas
                };

                return '<span class="inline-block px-2 py-1 rounded bg-slate-100 text-xs font-medium ' . $color . '">' . e($status) . '</span>';
            })
            ->addColumn('period', function ($row) {
                $start = $row->start_date?->translatedFormat('d M Y');
                $end   = $row->end_date?->translatedFormat('d M Y');

                if (!$start && !$end) {
                    return '<span class="text-slate-500">Tanpa batas</span>';
                }
                if ($start && $end) {
                    return $start === $end ? $start : $start . ' s/d ' . $end;
                }

                return $start ? 'Mulai ' . $start : 'Sampai ' . $end;
            })
            ->addColumn('active_days', function ($row) {
                $days = array_values($row->active_days ?? []);

                if (count($days) === 0 || count($days) === 7) {
                    return '<span class="text-slate-500">Setiap hari</span>';
                }
                if ($days === ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']) {
                    return 'Senin - Jumat';
                }

                return collect($days)
                    ->map(fn ($d) => '<span class="inline-block px-1.5 py-0.5 mr-1 mb-1 rounded bg-slate-100 text-xs">' . e(Str::substr($d, 0, 3)) . '</span>')
                    ->implode('');
            })
            ->editColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Nonaktif</span>';
            })
            ->addColumn('total_students', function ($row) {
                return '<span class="inline-block px-2 py-1 rounded bg-slate-100 text-xs">' . (int) $row->student_persons_count . ' siswa</span>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('name', 'core_auto_attendance_groups.name $1')
            ->orderColumn('status', 'core_auto_attendance_groups.status $1')
            ->orderColumn('period', 'core_auto_attendance_groups.start_date $1')
            ->orderColumn('is_active', 'core_auto_attendance_groups.is_active $1')
            ->orderColumn('total_students', 'student_persons_count $1')
            ->orderColumn('created_at', 'core_auto_attendance_groups.created_at $1')

            ->setRowId('id');
    }

    public function query(AttendanceAutomatic $model): QueryBuilder
    {
        $query = $model->query()->withCount('studentPersons');

        if ($key = request()->input('search.value')) {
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
            ->orderBy(8, 'desc') // created_at, terbaru di atas
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(100)
                  ->addClass('text-center'),
            Column::make('name')->title('Nama'),
            Column::make('description')->title('Deskripsi')->orderable(false),
            Column::make('status')->title('Status Presensi')->searchable(false),
            Column::make('period')->title('Periode')->searchable(false),
            Column::make('active_days')->title('Hari Aktif')->searchable(false)->orderable(false),
            Column::make('is_active')->title('Aktif'),
            Column::make('total_students')->title('Peserta')->searchable(false),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'PresensiOtomatis_' . date('YmdHis');
    }
}