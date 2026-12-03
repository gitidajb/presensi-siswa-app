<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\AchievementCategory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AchievementCategoryDataTable extends DataTable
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
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>
                </div>
                ';
                return $data;
            })
            ->addColumn('severity', fn($row) => e(optional($row->achievementSeverity)->name))
            ->addColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500">Tidak Aktif</span>';
            })

            // Pencarian (termasuk relasi); menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                $q->orWhere('code', 'ilike', '%' . $key . '%');
                $q->orWhere('name', 'ilike', '%' . $key . '%');
                $q->orWhereHas('achievementSeverity', fn($w) => $w->where('name', 'ilike', '%' . $key . '%'));
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('code', 'edu_achievement_categories.code $1')
            ->orderColumn('name', 'edu_achievement_categories.name $1')
            ->orderColumn('point', 'edu_achievement_categories.point $1')
            ->orderColumn('is_active', 'edu_achievement_categories.is_active $1')
            ->orderColumn('created_at', 'edu_achievement_categories.created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(AchievementCategory $model): QueryBuilder
    {
        return $model->query()->with(['achievementSeverity']);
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
            Column::make('code')->title('Kode'),
            Column::make('name')->title('Nama'),
            Column::computed('severity')->title('Tingkat'),
            Column::make('point')->title('Poin'),
            Column::make('is_active')->title('Status'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'AchievementCategory_' . date('YmdHis');
    }
}
