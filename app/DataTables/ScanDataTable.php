<?php

namespace App\DataTables;

use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ScanDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'nama_lengkap', 'tanggal_masuk', 'tanggal_keluar','status_kehadiran'])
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
            ->addColumn('nama_lengkap', function ($row) {
                return '<div class="flex items-center">
                <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                    <img alt="Midone - HTML Admin Template" src="'.asset('storage/'.$row->siswa->avatar).'">
                </div>
                <div class="ml-4 mr-auto">
                    <div class="">'.$row->siswa->nama_lengkap.'</div>
                    <div class="text-sm text-slate-500">'.$row->siswa->kelas->nama.'</div>
                </div>
            </div>';
            })
            ->addColumn('status_kehadiran', function ($row) {
                if ($row->status_kehadiran == 'Lambat') {
                    return '
                        <div class="font-medium text-danger">'.$row->status_kehadiran.'</div>
                        <div class="text-sm text-danger">'.$row->terlambat.'</div>
                    ';
                } 
                if ($row->status_kehadiran == 'Hadir') {
                    return '<div class="font-medium text-success">On time</div>';
                }
                if ($row->status_kehadiran == 'Izin') {
                    return '<div class="font-medium text-warning">Izin</div>';
                }
                if ($row->status_kehadiran == 'Sakit') {
                    return '<div class="font-medium text-warning">Sakit</div>';
                }
                if ($row->status_kehadiran == 'Alpa') {
                    return '<div class="font-medium text-danger">Alpa</div>';
                }
            })
            ->addColumn('tanggal_masuk', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->tanggal_masuk)->translatedFormat('H:i:s');
            })
            ->addColumn('tanggal_keluar', function ($row) {
                if ($row->tanggal_keluar) {
                    Carbon::setLocale('id');
                    return Carbon::parse($row->tanggal_keluar)->translatedFormat('H:i:s');
                }
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Absensi $model): QueryBuilder
    {
        $query = $model->orderBy('id', 'desc'); 
        $query->whereDate('created_at', now()->toDateString());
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
                    // ->dom('Bfrtip')
                    ->dom('<"top"><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"p><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>')
                    ->orderBy(1)
                    ->parameters([
                        
                        'searching'=> false, 
                        'lengthChange' => false,
                        'info'=> false,
                        'language' => false,

                    ])
                    ;
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        $column[] = Column::make('nama_lengkap')->title('Siswa')->searchable(false)->orderable(false);
        $column[] = Column::make('tanggal_masuk')->title('Jam Masuk')->searchable(false)->orderable(false);
        $column[] = Column::make('tanggal_keluar')->title('Jam Keluar')->searchable(false)->orderable(false);
        $column[] = Column::make('status_kehadiran')->title('Status')->searchable(false)->orderable(false);
        return $column;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Absensi_' . date('YmdHis');
    }
}
