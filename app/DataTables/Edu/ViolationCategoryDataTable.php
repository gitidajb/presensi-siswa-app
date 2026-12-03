<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\ViolationCategory;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ViolationCategoryDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at', 'is_active'])
            ->addColumn('action', function ($row) {
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->addColumn('severity', fn($row) => e(optional($row->violationSeverity)->name))
            ->addColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Tidak Aktif</span>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // FILTER COLUMNS
            ->filterColumn('code', function ($query, $keyword) {
                $query->where('edu_violation_categories.code', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('name', function ($query, $keyword) {
                $query->where('edu_violation_categories.name', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('severity', function ($query, $keyword) {
                // Perbaikan: hapus $keyword dari parameter closure dan gunakan `use ($keyword)`
                $query->whereHas('violationSeverity', function ($q) use ($keyword) {
                    $q->where('name', 'ilike', "%{$keyword}%");
                });
            })
            ->filterColumn('point', function ($query, $keyword) {
                $query->whereRaw('CAST(edu_violation_categories.point AS TEXT) ILIKE ?', ["%{$keyword}%"]);
            })
            ->filterColumn('is_active', function ($query, $keyword) {
                if ($keyword !== '') {
                    $query->where('edu_violation_categories.is_active', $keyword);
                }
            })
            ->filterColumn('created_at', function ($query, $keyword) {
                $query->whereRaw('CAST(edu_violation_categories.created_at AS TEXT) ILIKE ?', ["%{$keyword}%"]);
            })

            // ORDER COLUMNS
            ->orderColumn('code', 'edu_violation_categories.code $1')
            ->orderColumn('name', 'edu_violation_categories.name $1')
            ->orderColumn('point', 'edu_violation_categories.point $1')
            ->orderColumn('is_active', 'edu_violation_categories.is_active $1')
            ->orderColumn('created_at', 'edu_violation_categories.created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(ViolationCategory $model): QueryBuilder
    {
        // Eager load relasi agar tidak N+1 query saat render kolom severity
        return $model->newQuery()->with('violationSeverity');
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
                'complete' => GlobalConfigDatatable::getInitColumnSearchScript($getColumns),
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(6, 'desc') // Indeks 6 adalah kolom created_at
            ->parameters($parameters);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        $is_active = json_encode([
            ['label' => 'Pilih Semua', 'value' => ''],
            ['label' => 'Aktif', 'value' => 1],
            ['label' => 'Tidak Aktif', 'value' => 0],
        ]);
        $severity = json_encode([
            ['label' => 'Pilih Semua', 'value' => ''],
            ['label' => 'Ringan', 'value' => 'Ringan'],
            ['label' => 'Sedang', 'value' => 'Sedang'],
            ['label' => 'Berat', 'value' => 'Berat'],
            ['label' => 'Sangat Berat', 'value' => 'Sangat Berat'],
        ]);

        return [
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center')
                ->attributes(['data-type' => 'select', 'data-name' => 'action', 'data-label' => 'Action', 'data-value' => GlobalConfigDatatable::lines()]),
            Column::make('code')
                ->title('Kode')
                ->attributes(['data-type' => 'text', 'data-name' => 'code', 'data-label' => 'Kode', 'data-value' => null]),
            Column::make('name')
                ->title('Nama')
                ->attributes(['data-type' => 'text', 'data-name' => 'name', 'data-label' => 'Nama', 'data-value' => null]),
            Column::make('severity')
                ->title('Tingkat')
                ->attributes(['data-type' => 'select', 'data-name' => 'severity', 'data-label' => 'Tingkat', 'data-value' => $severity]),
            Column::make('point')
                ->title('Poin')
                ->attributes(['data-type' => 'text', 'data-name' => 'point', 'data-label' => 'Poin', 'data-value' => null]),
            Column::make('is_active')
                ->title('Status')
                ->attributes(['data-type' => 'select', 'data-name' => 'is_active', 'data-label' => 'Status', 'data-value' => $is_active]),
            Column::make('created_at')
                ->title('Dibuat Pada')
                ->attributes(['data-type' => 'date', 'data-name' => 'created_at', 'data-label' => 'Created At', 'data-value' => null]),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'ViolationCategory_' . date('YmdHis');
    }
}
