<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Core\Role;
use App\Models\Edu\Personnel;
use App\Models\Edu\Subject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PersonnelDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'name', 'divisi', 'mapel', 'code', 'status', 'akun', 'hire_date', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return edit('.$row->id.')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    '.$btnDelete.'
                </div>
                ';
                return $data;
            })
            ->addColumn('name', function ($row) {
                return '<div class="flex items-center">
                <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                    <img alt="Avatar" src="'.$row->avatar_url.'">
                </div>
                <div class="ml-4 mr-auto">
                    <div class="font-medium">'.$row->name.'</div>
                </div>
            </div>';
            })
            ->addColumn('status', function ($row) {
                $badge = $row->status == 'active' ? 'success' : 'danger';
                return '<span class="badge badge-'.$badge.'">'.ucfirst($row->status).'</span>';
            })
            ->addColumn('akun', function ($row) {
                $acc = $row->account;
                if (!$acc) {
                    return '<span class="text-slate-400 text-xs">Belum ada akun</span>';
                }
                $on = $acc->status === 'active';
                return '<div class="font-medium text-xs">' . e($acc->username) . '</div>'
                    . '<span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] font-medium ' . ($on ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500') . '">'
                    . e($acc->role?->name ?? '-') . ($on ? '' : ' · nonaktif') . '</span>';
            })
            ->addColumn('hire_date', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->hire_date)->translatedFormat('d F Y');
            })
            ->addColumn('created_at', function ($row) {
                Carbon::setLocale('id');
                return Carbon::parse($row->created_at)->translatedFormat('d F Y');
            })
            ->addColumn('tetala', function ($row) {
                Carbon::setLocale('id');
                $birth_place = $row->birth_place;
                return $birth_place.', '.Carbon::parse($row->birth_date)->translatedFormat('d F Y');
            })
            ->addColumn('code', function ($row){
                $personnel_code = $row->code ? $row->code->code : '';
                return '
                    <span class="editable" data-id="'.$row->id.'" data-code="'.$personnel_code.'" data-field="personnel_code">
                        '.$personnel_code.'
                    </span>
                    <i class="edit-icon" style="cursor:pointer" data-id="'.$row->id.'" data-code="'.$personnel_code.'" data-field="personnel_code">✏️</i>
                ';
            })
            ->addColumn('divisi', function ($row){
                $value = '';
                foreach ($row->divisions as $division) {
                    $value .= '<span class="bg-slate-200 text-gray-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded">'.$division->role->code.'</span>';
                }
                return rtrim($value, ', ');
            })

            ->addColumn('mapel', function ($row){
                $value = '';
                foreach ($row->subjects as $subject) {
                    $value .= '<span class="bg-slate-200 text-gray-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded">'.$subject->subject->code.'</span>';
                }
                return rtrim($value, ', ');
            })
            // ✅ Kolom yang bisa diurut
            ->orderColumn('name', 'edu_personnels.name $1')
            ->orderColumn('nip', 'edu_personnels.nip $1')
            ->orderColumn('email', 'edu_personnels.email $1')
            ->orderColumn('phone_number', 'edu_personnels.phone_number $1')
            ->orderColumn('hire_date', 'edu_personnels.hire_date $1')
            ->orderColumn('created_at', 'edu_personnels.created_at $1')
            
            // filterable
            ->filterColumn('name', function($query, $keyword) {
                $query->where('edu_personnels.name', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('nip', function($query, $keyword) {
                $query->where('edu_personnels.nip', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('status', function($query, $keyword) {
                $query->where('edu_personnels.status', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('tetala', function($query, $keyword) {
                $query->where('edu_personnels.birth_place', 'ilike', "%{$keyword}%");
                $query->orWhereRaw('CAST(edu_personnels.birth_date AS TEXT) ILIKE ?', ["%{$keyword}%"]);
            })
            ->filterColumn('code', function($query, $keyword) {
                $query->whereHas('code', function($q) use ($keyword) {
                    $q->where('code', 'ilike', "%{$keyword}%");
                });
            })
            ->filterColumn('divisi', function($query, $keyword) {
                $query->whereHas('divisions.role', function($q) use ($keyword) {
                    $q->whereRaw('CAST(id AS TEXT) ILIKE ?', ["%{$keyword}%"]);
                });
            })
            ->setRowId('id');
    }

    public function query(Personnel $model): QueryBuilder
    {
        $query = $model->select('edu_personnels.*')->with('account.role');

        // Filter by name or nip
        if (request()->has('name') && request('name') != '') {
            $nama = request('name');
            $query->where(function($q) use ($nama) {
                $q->where('name', 'ilike', '%' . $nama . '%')
                  ->orWhere('nip', 'ilike', '%' . $nama . '%');
            });
        }

        if (request()->has('status') && request('status') != '') {
            $query->where('status', request('status'));
        }

        return $query;
    }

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
                'data' => 'function(d) {
                    d.name = $("#input-filter-name").val();
                    d.status = $("#input-filter-status").val();
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        $statusOptions = json_encode([
            ['label'=>'Filter Semua', 'value' => ''],
            ['label'=>'Active', 'value' => 'active'],
            ['label'=>'Inactive', 'value' => 'inactive']
        ]);

        $roles = Role::all();
        $arrValue[] = ['label'=>'Filter Semua', 'value' => ''];
        foreach ($roles as $key => $value) {
            $arrValue[] = ['label' => $value->name, 'value' => $value->id];
        }
        $dataValueDivisions = json_encode($arrValue);
        $subjects = Subject::all();
        $arrValueSubjects[] = ['label'=>'Filter Semua', 'value' => ''];
        foreach ($subjects as $key => $value) {
            $arrValueSubjects[] = ['label' => $value->name, 'value' => $value->id];
        }
        $dataValueSubjects = json_encode($arrValueSubjects);
        $column[] = Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center')->attributes(['data-type' => 'select', 'data-name' => 'action', 'data-label' => 'Action', 'data-value' => GlobalConfigDatatable::lines()]);
        $column[] = Column::make('divisi')->title('Divisi')->attributes(['data-type' => 'select', 'data-name' => 'divisi', 'data-label' => 'Divisi', 'data-value' => $dataValueDivisions]);
        $column[] = Column::make('mapel')->title('Mapel')->attributes(['data-type' => 'select', 'data-name' => 'mapel', 'data-label' => 'Mapel', 'data-value' => $dataValueSubjects]);
        $column[] = Column::make('name')->title('Nama Lengkap')->attributes(['data-type' => 'text', 'data-name' => 'name', 'data-label' => 'Nama Lengkap', 'data-value' => null]);
        $column[] = Column::make('nip')->title('NIP')->attributes(['data-type' => 'text', 'data-name' => 'nip', 'data-label' => 'NIP', 'data-value' => null]);
        // $column[] = Column::make('code')->title('Code')->attributes(['data-type' => 'text', 'data-name' => 'code', 'data-label' => 'Code', 'data-value' => null]);
        $column[] = Column::make('email')->title('Email')->attributes(['data-type' => 'text', 'data-name' => 'email', 'data-label' => 'Email', 'data-value' => null]);
        $column[] = Column::make('phone_number')->title('No. Telp')->attributes(['data-type' => 'text', 'data-name' => 'phone_number', 'data-label' => 'No. Telp', 'data-value' => null]);
        $column[] = Column::make('gender')->title('L/P')->attributes(['data-type' => 'text', 'data-name' => 'gender', 'data-label' => 'L/P', 'data-value' => null]);
        $column[] = Column::make('tetala')->title('Tetala')->attributes(['data-type' => 'text', 'data-name' => 'tetala', 'data-label' => 'Tetala', 'data-value' => null]);
        $column[] = Column::make('hire_date')->title('Tanggal Masuk')->attributes(['data-type' => 'date', 'data-name' => 'hire_date', 'data-label' => 'Tanggal Masuk', 'data-value' => null]);
        $column[] = Column::make('status')->title('Status')->attributes(['data-type' => 'select', 'data-name' => 'status', 'data-label' => 'Status', 'data-value' => $statusOptions]);
        $column[] = Column::computed('akun')->title('Akun')->orderable(false)->searchable(false);
        $column[] = Column::make('address')->title('Alamat')->attributes(['data-type' => 'text', 'data-name' => 'address', 'data-label' => 'Alamat', 'data-value' => null]);
        $column[] = Column::make('created_at')->title('Tanggal Buat')->attributes(['data-type' => 'date', 'data-name' => 'created_at', 'data-label' => 'Tanggal Buat']);
        
        return $column;
    }

    protected function filename(): string
    {
        return 'Personnel_' . date('YmdHis');
    }
}