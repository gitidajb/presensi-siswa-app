<?php

namespace App\DataTables\Core;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\CardTemplate;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;

class CardTemplateDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'template', 'is_active', 'created_at', 'created_by'])

            ->addColumn('action', function ($row) {
                $buttons = '<div class="flex justify-center items-center gap-2">';
                
                // Edit button
                if (!$row->is_active) {
                    $buttons .= '<a href="' . route('core.card-template.edit', $row->id) . '" class="btn btn-rounded w-8 h-8 btn-primary-soft btn-sm" title="Edit"><i class="fa fa-edit"></i></a>';
                }
                
                // Set Active button
                if (!$row->is_active) {
                    $buttons .= '<button class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm" onclick="setActive(' . $row->id . ', true)" title="Set Active"><i class="fa fa-check"></i></button>';
                } else {
                    $buttons .= '<button class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm" onclick="setActive(' . $row->id . ', false)" title="Set Not Active"><i class="fa fa-unlock"></i></button>';
                }
                
                // Delete button (only if not active)
                if (!$row->is_active) {
                    $buttons .= '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="deleteTemplate(' . $row->id . ')" title="Delete"><i class="fa fa-trash"></i></button>';
                }
                
                $buttons .= '</div>';
                return $buttons;
            })
            ->addColumn('is_active', function ($row) {
                $badge = $row->is_active ? 'badge bg-success text-white' : 'badge bg-danger text-white';
                $text = $row->is_active ? 'Aktif' : 'Tidak Aktif';
                return '<span class="p-1 border rounded-full px-2 ' . $badge . '">' . $text . '</span>';
            })
            ->addColumn('template', function ($row) {
                return '
                    <div class="flex gap-2">
                        <div class="w-16 h-12 flex aling-item-center">
                            <img src="' . asset('storage/' . $row->bg_card_front) . '" alt="Card Front">
                        </div>
                        <div>
                            <div class="font-medium text-base">' . $row->name . '</div>
                            <div class="text-slate-500 text-sm">Dibuat Oleh: ' . $row->createdBy->name . '</div>
                        </div>
                    </div>
                ';
            })
            ->addColumn('created_by', function ($row) {
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })
            ->setRowId('id');
    }

    /**
     * Get the query object to be processed by dataTables.
     */
    public function query(CardTemplate $model): QueryBuilder
    {
        $query = $model->newQuery();
        if ($key = request()->search['value'] ?? null) {
            $query->where('name', 'ilike', '%' . $key . '%');
        }
        return $query;
    }

    /**
     * Optional method if you want to use html builder.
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
        return [
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(120)
                ->addClass('text-center'),
            Column::make('template')->title('Template')->addClass('p-0'),
            Column::make('is_active')->title('Status'),
            Column::make('created_by')->title('Dibuat Oleh'),
            Column::make('created_at')->title('Dibuat Pada'),
        ];
    }

    /**
     * Get filename for export.
     */
    protected function filename(): string
    {
        return 'CardTemplates_' . date('YmdHis');
    }
}
