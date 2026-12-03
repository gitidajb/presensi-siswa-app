<?php

namespace App\DataTables\Portal;

use App\Models\Portal\PortalCeritaAlumni;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PortalCeritaAlumniDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'name' , 'status'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(\'' . route("portal.cerita-alumni.destroy.data", $row->id) . '\', \'dataTableCeritaAlumni\');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-cerita-alumni-confirmation-modal" onclick="return editDataCeritaAlumni('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(PortalCeritaAlumni $model): QueryBuilder
    {
        $query = $model->orderBy('id', 'desc');
        return $query->newQuery();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('dataTableCeritaAlumni')
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->ajax([
                        'url' => route('portal.cerita-alumni.data'),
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
                    ->dom('<"top"><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>')
                    ->orderBy(1)
                    ->parameters([
                        'searching'=> false, 
                        'lengthChange' => false,
                        'pageLength' => 500, 
                        'info'=> false,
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
                  ->addClass('text-center')->title('AKSI')->orderable(false)->searchable(false),
            Column::make('name')->title('NAMA')->orderable(false)->searchable(false),
            Column::make('year')->title('TAHUN')->orderable(false)->searchable(false),
            Column::make('story')->title('CERITA')->orderable(false)->searchable(false)
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'CeritaAlumni_' . date('YmdHis');
    }
}
