<?php

namespace App\DataTables\Portal;

use App\Models\Kelas;
use App\Models\Portal\PortalTags;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PortalTagsDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
            })
            ->addColumn('created_by', function ($row) {
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('created_at', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->created_at)->translatedFormat('d F Y');
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(PortalTags $model): QueryBuilder
    {
        $query = $model->orderBy('id', 'desc');
        if ($key = request()->search['value']) {
            $query->orWhere('name', 'ilike', '%' . $key . '%');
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
                        'complete' => 'function() {
                            $("#loading").addClass("hide");
                        }'
                    ])
                    // ->dom('Bfrtip')
                    ->dom('<"top"B><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"p><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>')
                    ->orderBy(1)
                    ->parameters([
                        'buttons'      => [
                            [
                                'extend' => 'copy',
                                'text' => '<i class="fa fa-copy" aria-hidden="true"></i> Copy',
                                'className' => 'btn mt-2 btn-rounded btn-primary-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [1,2,3]
                                ]
                                
                            ],
                            [
                                'extend' => 'print',
                                'text' => '<i class="fa fa-print" aria-hidden="true"></i> Print',
                                'className' => 'btn mt-2 btn-rounded btn-warning-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [1,2,3]
                                ]
                                
                            ],
                            [
                                'extend' => 'excel',
                                'text' => '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel',
                                'className' => 'btn mt-2 btn-rounded btn-success-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [1,2,3]
                                ]
                                
                            ],
                            [
                                'extend' => 'pdf',
                                'text' => '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf',
                                'className' => 'btn mt-2 btn-rounded btn-danger-soft',
                                'exportOptions' => [
                                    'columns' => [1,2,3]
                                ]
                                
                            ],

                        ],
                        'searching'=> true, 
                        'lengthChange' => true,
                        'info'=> true,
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
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center'),
            Column::make('name'),
            Column::make('slug')->title('Slug'),
            Column::make('color')->title('Color'),
            Column::make('created_by')->title('Created By'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Kelas_' . date('YmdHis');
    }
}
