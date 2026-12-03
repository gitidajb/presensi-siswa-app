<?php

namespace App\DataTables\Ppdb;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Ppdb\RegistrationDocument;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RegistrationDocumentDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'is_required', 'is_active'])
            ->addColumn('action', function ($row) {
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->editColumn('is_required', function ($row) {
                $class = $row->is_required ? 'text-danger' : 'text-slate-500';
                return '<span class="' . $class . ' font-medium">' . e($row->type_label) . '</span>';
            })
            ->editColumn('allowed_extensions', function ($row) {
                return e(strtoupper(implode(', ', $row->allowed_extensions ?? [])));
            })
            ->editColumn('max_size_kb', function ($row) {
                return $row->max_size_kb >= 1024
                    ? rtrim(rtrim(number_format($row->max_size_kb / 1024, 1, ',', '.'), '0'), ',') . ' MB'
                    : $row->max_size_kb . ' KB';
            })
            ->editColumn('is_active', function ($row) {
                return $row->is_active
                    ? '<span class="text-success font-medium">Aktif</span>'
                    : '<span class="text-slate-500 font-medium">Nonaktif</span>';
            })

            // Pencarian; menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                // Filter jenis dokumen: 1 = wajib, 0 = opsional, kosong = semua
                $type = request('is_required');
                if ($type !== null && $type !== '' && in_array((string) $type, ['0', '1'], true)) {
                    $query->where('is_required', (bool) $type);
                }

                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                        $q->orWhere('name', 'ilike', '%' . $key . '%');
                        $q->orWhere('description', 'ilike', '%' . $key . '%');
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('sort_order', 'ppdb_registration_documents.sort_order $1')
            ->orderColumn('name', 'ppdb_registration_documents.name $1')
            ->orderColumn('is_required', 'ppdb_registration_documents.is_required $1')
            ->orderColumn('max_size_kb', 'ppdb_registration_documents.max_size_kb $1')
            ->orderColumn('is_active', 'ppdb_registration_documents.is_active $1')
            ->orderColumn('created_at', 'ppdb_registration_documents.created_at $1')

            ->setRowId('id');
    }

    public function query(RegistrationDocument $model): QueryBuilder
    {
        return $model->query();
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
                // kirim filter jenis dokumen ke server
                'data' => 'function(d) { d.is_required = $("#filter-type").val(); }',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(1, 'asc') // urutan tampil (sort_order)
            ->parameters($parameters);
    }

    public function getColumns(): array
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center'),
            Column::make('sort_order')->title('Urutan')->width(70),
            Column::make('name')->title('Nama Dokumen'),
            Column::make('is_required')->title('Jenis'),
            Column::make('allowed_extensions')->title('Format')->orderable(false)->searchable(false),
            Column::make('max_size_kb')->title('Maks. Ukuran'),
            Column::make('is_active')->title('Status'),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'DokumenPendaftaran_' . date('YmdHis');
    }
}
