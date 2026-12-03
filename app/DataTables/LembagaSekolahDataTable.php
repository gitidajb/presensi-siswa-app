<?php

namespace App\DataTables;

use App\Models\Kelas;
use App\Models\LembagaSekolah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class LembagaSekolahDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action','created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button disabled title="Lembaga ini tidak dapat di hapus karena sudah digunakan di transaksi lain. seperti siswa, kelas, jadwal, dan lain sebagainya" class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm"><i class="fa fa-times"></i></button>';
                if ($row->users->count() == 0
                && $row->kelas->count() == 0
                && $row->siswa->count() == 0
                && $row->roles->count() == 0
                && $row->id != 1
                && session()->get('lembaga')->id != $row->id) {
                    $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                }
                
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#display-confirmation-modal" onclick="return displayData('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-monitor"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg></button>
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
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
    public function query(LembagaSekolah $model): QueryBuilder
    {
        $query = $model->orderBy('id', 'asc');
        if ($key = request()->search['value']) {
            $query->orWhere('nama', 'ilike', '%' . $key . '%');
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
            Column::make('nama_lembaga'),
            Column::make('slogan'),
            Column::make('tingkat'),
            Column::make('nama_kepala_sekolah')->title('Kepala Sekolah'),
            Column::make('nomor_telepon')->title('No Telp'),
            Column::make('email'),
            Column::make('status'),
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
