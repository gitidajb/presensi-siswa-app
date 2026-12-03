<?php

namespace App\DataTables\Portal;

use App\Models\Jadwal;
use App\Models\Portal\PortalMenus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PortalMenuDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['name', 'children'])
            ->addColumn('name', function ($row) {
                return $row->name;
            })
            ->addColumn('children', function ($row) {
                return $this->getCategoryChildren($row->id);
                return $row->children()->orderBy('sort_order', 'asc')->get();
            })
            ->addColumn('name', function ($row) {
                $delete = '';
                if (\App\Support\Rbac::can('delete')) {
                    $delete = '<button class="btn cursor-disable btn-rounded w-6 h-6 btn-secondary-soft btn-sm mr-2"><i class="fa fa-times"></i></button>';
                }
                if (count($row->children) <= 0 && $row->id != 1) {
                    if (\App\Support\Rbac::can('delete')) {
                        $delete = '<button class="btn btn-rounded w-6 h-6 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                    }
                }
                $add = '';
                if (\App\Support\Rbac::can('create')) {
                    $add = '<button data-tw-toggle="modal" data-tw-target="#add-confirmation-modal" onclick="return add(' . $row->id . ', ' . $row->parent_id . ')" class="btn btn-rounded w-6 h-6 btn-success-soft btn-sm mr-2"><i class="fa fa-plus"></i></button>';
                }

                $btn = '';
                if (\App\Support\Rbac::can('edit')) {
                    $btn = '<button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ', ' . $row->parent_id . ')" class="btn btn-rounded w-6 h-6 btn-primary-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>';
                }

                $data = '
                    <div class="flex justify-center items-center">
                    ' . $add . $btn . $delete . '
                    </div>
                ';
                $nama = '<div class="flex items-center"> ' . $data . ' <div class="ml-6 mr-3">' . $row->icons . '</div> ' . $row->name . '</div>';
                return $nama;
            })

            ->setRowId('id');
    }

    private function getCategoryChildren($parentId)
    {
        $categories = PortalMenus::orderBy('sort_order', 'asc')->where('parent_id', $parentId)->get();
        foreach ($categories as &$category) {
            $category->children = $this->getCategoryChildren($category->id);
        }

        return $categories;
    }
    /**
     * Get the query source of dataTable.
     */
    public function query(PortalMenus $model): QueryBuilder
    {
        $query = $model->with('children')->whereNull('parent_id');

        if (request()->search) {
            if ($key = request()->search['value']) {
                $query->orWhere('name', 'ilike', '%' . $key . '%');
            }
        }
        return $query->newQuery();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('datatable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->ajax([
                'type' => 'GET',
                'data' => 'function(d) {
                        }',
                'beforeSend' => 'function() {
                            $("#loading").removeClass("hide");
                        }',
                'complete' => 'function(data) {
                            $("#loading").addClass("hide");
                        }',

            ])
            // ->dom('Bfrtip')
            ->dom('<"top"B><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"p><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>')
            ->orderBy(1)
            ->parameters([
                'buttons'      => [
                    [
                        'extend' => 'copy',
                        'text' => '<i class="fa fa-copy" aria-hidden="true"></i> Copy',
                        'className' => 'btn hide mt-2 btn-rounded btn-primary-soft mr-2',
                        'exportOptions' => [
                            'columns' => [1, 2, 3, 4, 5]
                        ]
                    ],
                    [
                        'extend' => 'print',
                        'text' => '<i class="fa fa-print" aria-hidden="true"></i> Print',
                        'className' => 'btn hide mt-2 btn-rounded btn-warning-soft mr-2',
                        'exportOptions' => [
                            'columns' => [1, 2, 3, 4, 5]
                        ]
                    ],
                    [
                        'extend' => 'excel',
                        'text' => '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel',
                        'className' => 'btn hide mt-2 btn-rounded btn-success-soft mr-2',
                        'exportOptions' => [
                            'columns' => [1, 2, 3, 4, 5]
                        ]
                    ],
                    [
                        'extend' => 'pdf',
                        'text' => '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf',
                        'className' => 'btn hide mt-2 btn-rounded btn-danger-soft',
                        'exportOptions' => [
                            'columns' => [1, 2, 3, 4, 5]
                        ]
                    ],

                ],
                'drawCallback' => 'function(settings) {
                            var table = this.api();
                            var rows = table.rows({ page: "current" }).nodes();
                            
                            rows.each(function(row) {
                                var data = table.row(row).data();
                                var dataArray = JSON.parse(data.children)
                                if(!data.is_active){
                                    $(row).addClass(`bg-slate-200`);
                                }
                                if (dataArray.length > 0) {
                                    var childHtml = formatChildren(dataArray , 1);
                                    $(row).after(childHtml);
                                }
                            });
                        }',
                'searching' => true,
                'lengthChange' => true,
                'pageLength' => 500,
                'info' => true,
                'language' => [
                    'paginate' => [
                        'next' => '&raquo;',
                        'previous' => '&laquo;',
                        'first' => '&lt;',
                        'last' => '&gt;',
                    ]
                ],
            ])
        ;
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        $columns[] = Column::make('name')->title('Menu');
        return $columns;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Roles_' . date('YmdHis');
    }
}
