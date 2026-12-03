<?php

namespace App\DataTables\Edu;

use App\DataTables\Concerns\StudentRecordFilters;
use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Edu\StudentViolation;
use App\Models\Std\Student;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class StudentViolationDataTable extends DataTable
{
    use StudentRecordFilters;

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at', 'evidence_path', 'status'])
            ->addColumn('action', function ($row) {
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm mr-2" title="Detail"><i class="fa fa-eye"></i></button>
                    ' . (StudentViolation::canEdit($row->status) ? (( $row->status == 'dibuat') ? '<button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2" title="Edit"><i class="fa fa-edit"></i></button>' : '') : '') . '
                    ' . (StudentViolation::canDelete($row->status) ? (( $row->status == 'dibuat') ? '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');" title="Hapus"><i class="fa fa-trash"></i></button>' : '') : '') . '
                </div>
                ';
                return $data;
            })
            ->addColumn('student', fn($row) => e(optional($row->student)->name))
            ->addColumn('category', fn($row) => e(optional($row->category)->name))
            ->addColumn('point', fn($row) => e(optional($row->point)->points_delta))
            ->addColumn('occurred_at', fn($row) => $row->occurred_at ? Carbon::parse($row->occurred_at)->format('d/m/Y H:i') : '-')
            ->addColumn('status', fn($row) => StudentViolation::statusBadge($row->status))
            ->addColumn('evidence_path', fn($row) => $row->evidence_path
                ? '<a href="' . e($row->evidence_url) . '" target="_blank" class="text-primary underline">Lihat</a>'
                : '-')

            // Pencarian (termasuk relasi); menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                        $q->orWhere('description', 'ilike', '%' . $key . '%');
                        $q->orWhereHas('student', fn($w) => $w->where('name', 'ilike', '%' . $key . '%'));
                        $q->orWhereHas('category', fn($w) => $w->where('name', 'ilike', '%' . $key . '%'));
                        $q->orWhereHas('createdBy', fn($w) => $w->where('username', 'ilike', '%' . $key . '%'));
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })
            ->addColumn('created_by', function ($row) {
                return $row->createdBy->name;
            })

            // ORDER COLUMNS
            ->orderColumn('occurred_at', 'edu_student_violations.occurred_at $1')
            ->orderColumn('status', 'edu_student_violations.status $1')
            ->orderColumn('created_at', 'edu_student_violations.created_at $1')
            ->orderColumn('point', function ($query, $order) {
                $query->orderBy(
                    StudentPointTransaction::query()
                        ->select('points_delta')
                        ->whereColumn('edu_student_point_transactions.source_id', 'edu_student_violations.id')
                        ->where('edu_student_point_transactions.source_type', StudentViolation::class)
                        ->limit(1),
                    $order
                );
            })

            // Jumlah per status untuk badge pada tab
            ->with('counts', $this->filteredStatusCounts(StudentViolation::class))
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(StudentViolation $model): QueryBuilder
    {
        $status = request('status');
        $status = array_key_exists((string) $status, StudentViolation::STATUS_STYLES) ? $status : 'all';
        $query = $model->query()->with(['student', 'category', 'createdBy']);
        $this->applyRecordFilters($query, 'edu_student_violations');
        if ($status != 'all') {
            $query->where('edu_student_violations.status', $status);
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
                'data' => $this->filterAjaxData(),
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center'),
            Column::computed('student')->title('Siswa'),
            Column::computed('category')->title('Kategori'),
            Column::make('point')->title('Poin'),
            Column::make('occurred_at')->title('Waktu'),
            Column::make('status')->title('Status'),
            Column::computed('evidence_path')->title('Bukti'),
            Column::make('created_by'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'StudentViolation_' . date('YmdHis');
    }
}