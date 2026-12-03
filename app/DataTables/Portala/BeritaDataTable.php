<?php

namespace App\DataTables\Portal;

use App\Models\Portal\PortalBerita;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class BeritaDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
        ->rawColumns(['title'])
        ->addColumn('title', function ($row) {
            $published = ($row->is_publish) ? '<span class="text-success">Published</span>' : '<span class="text-warning">Draft</span>';
            $btnUpdate = '<a class="flex items-center mr-3" href="'.route('berita.edit', $row->id).'"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="check-square" data-lucide="check-square" class="lucide lucide-check-square w-4 h-4 mr-1"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path></svg> Edit </a>';
            $btnDelete = '<a class="flex items-center text-danger cursor-pointer" onclick="hapus(' . $row->id . ');"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="trash-2" data-lucide="trash-2" class="lucide lucide-trash-2 w-4 h-4 mr-1"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg> Delete </a>';

            $kategori = '<div class="flex">';
            foreach ($row->kategoris as $value) {
                $kategori .= '<div class="px-2 py-1 text-xs bg-slate-200 text-success mr-2">'.$value->menu->name.'</div>';
            }

            $slider = '<span class="flex ml-auto items-center text-success mr-3"></span>';
            if ($row->is_carousel) {
                $slider = '<span class="flex ml-auto items-center text-success mr-3"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 mr-2 lucide-gallery-horizontal"><path d="M2 3v18"/><rect width="12" height="18" x="6" y="3" rx="2"/><path d="M22 3v18"/></svg> Active Slide </span>';
            }

            $kategori .= '</div>';
            $tags = '<div class="flex mt-1">';
            foreach ($row->tags as $value) {
                $tags .= '<div class="px-2 py-1 text-xs rounded-full bg-slate-100 mr-2" style="color: '.$value->tag->color.';">'.($value->tag->name ?? '').'</div>';
            }
            $tags .= '</div>';


            $html = '
                <div class="flex">
                    <div class="w-20 h-20 flex-none image-fit rounded-md overflow-hidden">
                        <img src="'.$row->thumbnail_url.'">
                    </div>
                    <div class="ml-4 mr-auto w-full">
                        <div class="flex">
                        '.$kategori.'<div class="font-small">'.$row->title.'</div>
                        </div>
                        <div class="text-slate-500 text-xs mt-1"> '.$published.' - '.Carbon::parse($row->created_at)->format('d M Y').'</div>
                        <div class="flex">
                            <div>
                                <div class="flex">
                                    <div class="w-5 h-5 image-fit zoom-in">
                                        <img alt="Midone - HTML Admin Template" class="tooltip rounded-full" src="'.$row->createdBy->avatar_url.'">
                                    </div>
                                    <div class="ml-2">'.$row->createdBy->name.'</div>
                                </div>
                                '.$tags.'
                            </div>
                            '.$slider.'
                            <span class="flex items-center text-warning mr-3"> '.$row->komentarsAll->count().' <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="message-square" data-lucide="message-square" class="lucide lucide-message-square w-4 h-4 mr-2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path></svg> Comments </span>
                            <a class="flex items-center text-success mr-3" href="'.route('berita.preview', $row->id).'"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="eye" data-lucide="eye" class="lucide lucide-eye w-4 h-4 mr-2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg> Show </a>
                            '.$btnUpdate.$btnDelete.'
                        </div>
                    </div>
                </div>

            ';
            return $html;
        })
        ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(PortalBerita $model): QueryBuilder
    {
        $query = $model->orderBy('id', 'desc');
        if (request()->search) {
            if ($key = request()->search['value']) {
                $query->orWhere('name', 'ilike', '%' . $key . '%');
            }
        }
        return $query;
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
                                    'columns' => [1,2,3,4,5]
                                ]
                            ],
                            [
                                'extend' => 'print',
                                'text' => '<i class="fa fa-print" aria-hidden="true"></i> Print',
                                'className' => 'btn hide mt-2 btn-rounded btn-warning-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [1,2,3,4,5]
                                ]
                            ],
                            [
                                'extend' => 'excel',
                                'text' => '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel',
                                'className' => 'btn hide mt-2 btn-rounded btn-success-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [1,2,3,4,5]
                                ]
                            ],
                            [
                                'extend' => 'pdf',
                                'text' => '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf',
                                'className' => 'btn hide mt-2 btn-rounded btn-danger-soft',
                                'exportOptions' => [
                                    'columns' => [1,2,3,4,5]
                                ]
                            ],

                        ],
                        
                        'searching'=> true, 
                        'lengthChange' => true,
                        'pageLength' => 10, 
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
        $columns[] = Column::make('title')->title('Daftar Postingan')->width(99);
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