<?php

namespace App\DataTables;

use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Crypt;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SiswaSummaryDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'kelas','nama_lengkap', 'absensi', 'lambat' , 'alpa', 'izin' ,'sakit' ,'tepat_waktu' ,'total_jam_terlambat' , 'total_jam_lebih_awal' , 'tidak_absen_pulang', 'lebih_awal' ,'created_at'])
            ->addColumn('kelas', function($row) {
                return $row->kelas->nama;
            })
            ->addColumn('absensi', function($row) {
                $hadir_count = $row->absensis->where('status_kehadiran', 'Hadir')->count();
                $lambat_count = $row->absensis->where('status_kehadiran', 'Lambat')->count();
                $count = $hadir_count + $lambat_count;
                if ($count == 0) return '';
                return $count; 
            })
            ->addColumn('alpa', function($row) {
                $hadir_count = $row->absensis->where('status_kehadiran', 'Hadir')->count();
                $lambat_count = $row->absensis->where('status_kehadiran', 'Lambat')->count();
                $s = $row->absensis->where('status_kehadiran', 'Sakit')->count();
                $i = $row->absensis->where('status_kehadiran', 'Izin')->count();
                $hadir = activeDaysInThisMonth() - ($hadir_count + $lambat_count + $s + $i);
                if ($hadir <= 0) return '';
                return $hadir; 
            })
            ->addColumn('izin', function($row) {
                $count = $row->absensis->where('status_kehadiran', 'Izin')->count();
                if ($count <= 0) return '';
                return $count; 
            })
            ->addColumn('sakit', function($row) {
                $count = $row->absensis->where('status_kehadiran', 'Sakit')->count();
                if ($count <= 0) return '';
                return $count; 
            })

            ->addColumn('lambat', function($row) {
                $count = $row->absensis->where('status_kehadiran', '!=','Sakit')->where('status_kehadiran', '!=','Izin')->where('status_kehadiran', 'Lambat')->count();
                if ($count <= 0) return '';
                return $count; 
            })
            ->addColumn('tepat_waktu', function($row) {
                $count = $row->absensis->where('status_kehadiran', 'Hadir')->count();
                if ($count <= 0) return '';
                return $count; 
            })

            ->addColumn('total_jam_terlambat', function($row) {
                $count = $row->absensis->where('status_kehadiran', 'Lambat');
                $totalSeconds = 0;
                foreach ($count as $key => $value) {
                    list($hours, $minutes, $seconds) = explode(":", $value->terlambat);
                    $totalSeconds += $hours * 3600 + $minutes * 60 + $seconds;
                }

                $totalHours = floor($totalSeconds / 3600);
                $totalSeconds %= 3600;
                $totalMinutes = floor($totalSeconds / 60);
                $totalSeconds %= 60;

                $totalTime = sprintf("%02d:%02d:%02d", $totalHours, $totalMinutes, $totalSeconds);
                return $totalTime == '00:00:00' ? '' : $totalTime;
            })
            ->addColumn('tidak_absen_pulang', function($row) {
                $s = $row->absensis->where('status_kehadiran','Sakit')->count();
                $i = $row->absensis->where('status_kehadiran','Izin')->count();
                $tap = $row->absensis->whereNull('tanggal_keluar')->count();
                $count = $tap-$s-$i;
                if ($count == 0) return '';
                return $count; 
            })
            ->addColumn('lebih_awal', function($row) {
                $count = $row->absensis->where('status_kehadiran', '!=','Sakit')->where('status_kehadiran', '!=','Izin')->whereNotNull('lebih_cepat')->count();
                if ($count == 0) return '';
                return $count; 
            })
            ->addColumn('total_jam_lebih_awal', function($row) {
                $count = $row->absensis->where('status_kehadiran', '!=','Sakit')->where('status_kehadiran', '!=','Izin')->whereNotNull('lebih_cepat');
                $totalSeconds = 0;
                foreach ($count as $key => $value) {
                    list($hours, $minutes, $seconds) = explode(":", $value->lebih_cepat);
                    $totalSeconds += $hours * 3600 + $minutes * 60 + $seconds;
                }

                $totalHours = floor($totalSeconds / 3600);
                $totalSeconds %= 3600;
                $totalMinutes = floor($totalSeconds / 60);
                $totalSeconds %= 60;

                $totalTime = sprintf("%02d:%02d:%02d", $totalHours, $totalMinutes, $totalSeconds);
                return $totalTime == '00:00:00' ? '' : $totalTime;
            })
            
            ->addColumn('nama_lengkap', function ($row) {
                return '<div class="flex items-center">
                <a class="mr-2" href="'.route("summary", Crypt::encrypt($row->id)).'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt-text"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M14 8H8"/><path d="M16 12H8"/><path d="M13 16H8"/></svg>
                </a>
                <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                    <img alt="Midone - HTML Admin Template" src="'.asset('storage/'.$row->avatar).'">
                </div>
                <div class="ml-4 mr-auto">
                    <div class="font-medium">'.$row->nama_lengkap.'</div>
                </div>
            </div>';
            })
            ->addColumn('created_at', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->created_at)->translatedFormat('01 F Y') . ' - ' . Carbon::parse($row->created_at)->translatedFormat('d F Y');
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Siswa $model): QueryBuilder
    {
        $query = $model->orderBy('kelas_id', 'asc')->where('status', 'Aktif');
        if (auth()->user()->role->name == 'Administrator' || auth()->user()->role->name == 'ajb') {
            $query->where('lembaga_sekolah_id', session('lembaga')['id']);
        }
        $query->with('absensis', function ($q) {
            return $q->whereBetween('tanggal_masuk', [date('Y-m-01'), date('Y-m-d', strtotime('+1 day'))]);
        });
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
                                    'columns' => [0,1,2,3,4,5,6,7,8,9,10,11]
                                ]
                                
                            ],
                            [
                                'extend' => 'print',
                                'text' => '<i class="fa fa-print" aria-hidden="true"></i> Print',
                                'className' => 'btn mt-2 btn-rounded btn-warning-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [0,1,2,3,4,5,6,7,8,9,10,11]
                                ]
                                
                            ],
                            [
                                'extend' => 'excel',
                                'text' => '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel',
                                'className' => 'btn mt-2 btn-rounded btn-success-soft mr-2',
                                'exportOptions' => [
                                    'columns' => [0,1,2,3,4,5,6,7,8,9,10,11]
                                ]
                                
                            ],
                            [
                                'extend' => 'pdf',
                                'text' => '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf',
                                'className' => 'btn mt-2 btn-rounded btn-danger-soft',
                                'exportOptions' => [
                                    'columns' => [0,1,2,3,4,5,6,7,8,9,10,11]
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
        $column[] = Column::make('nama_lengkap')->title('NAMA')->searchable(false)->orderable(false)->addClass('td-name border');
        $column[] = Column::make('kelas')->title('KLS')->searchable(false)->orderable(false)->addClass('border');
        $column[] = Column::make('absensi')->title('H')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('alpa')->title('A')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('izin')->title('I')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('sakit')->title('S')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('lambat')->title('L')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('lebih_awal')->title('PC')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('tepat_waktu')->title('TW')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('tidak_absen_pulang')->title('TAP')->searchable(false)->orderable(false)->addClass('border text-center');
        $column[] = Column::make('total_jam_terlambat')->title('TJT')->searchable(false)->orderable(false)->addClass('border');
        $column[] = Column::make('total_jam_lebih_awal')->title('TJPC')->searchable(false)->orderable(false)->addClass('border');
        // $column[] = Column::make('created_at')->title('Tanggal')->searchable(false)->orderable(false)->addClass('border');
        return $column;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Siswa_' . date('YmdHis');
    }
}
