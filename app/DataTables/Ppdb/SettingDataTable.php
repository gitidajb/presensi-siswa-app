<?php

namespace App\DataTables\Ppdb;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Ppdb\Setting;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Str;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SettingDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'key', 'value'])
            ->addColumn('action', function ($row) {
                return '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                </div>
                ';
            })
            ->editColumn('key', function ($row) {
                $hint = Setting::HINTS[$row->key] ?? null;

                return '<code class="font-medium">' . e($row->key) . '</code>'
                    . ($hint ? '<div class="text-xs text-slate-500 mt-1">' . e($hint) . '</div>' : '');
            })
            ->editColumn('value', function ($row) {
                $value = (string) $row->value;
                if ($value === '') {
                    return '<span class="text-slate-400">(kosong)</span>';
                }

                $url = Setting::resolveUrl($value);
                $isDrive = str_starts_with($value, 'gdrive:');   // nama file di Drive tidak punya ekstensi
                $label   = $isDrive ? 'File di Google Drive' : Str::limit($value, 60);

                if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $value) || ($isDrive && Setting::isImageKey($row->key))) {
                    return '<a href="' . e($url) . '" target="_blank"><img src="' . e($url) . '" alt="" style="height:56px;border-radius:6px;object-fit:contain"></a>'
                        . '<div class="text-xs text-slate-500 mt-1">' . e($label) . '</div>';
                }
                if ($isDrive) {
                    return '<a href="' . e($url) . '" target="_blank" class="text-primary underline">' . e($label) . '</a>';
                }
                if (preg_match('/\.pdf$/i', $value) || preg_match('#^https?://#i', $value)) {
                    return '<a href="' . e($url) . '" target="_blank" class="text-primary underline">' . e(Str::limit($value, 70)) . '</a>';
                }

                return e(Str::limit($value, 140));
            })
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                        $q->orWhere('key', 'ilike', '%' . $key . '%');
                        $q->orWhere('value', 'ilike', '%' . $key . '%');
                    });
                }
            })
            ->addColumn('updated_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->updated_at);
            })
            ->orderColumn('key', 'ppdb_settings.key $1')
            ->orderColumn('value', 'ppdb_settings.value $1')
            ->orderColumn('updated_at', 'ppdb_settings.updated_at $1')
            ->setRowId('id');
    }

    public function query(Setting $model): QueryBuilder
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
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => 'function() { $("#loading").addClass("hide"); }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(1, 'asc')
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
            Column::make('key')->title('Key'),
            Column::make('value')->title('Value'),
            Column::make('updated_at')->title('Diperbarui'),
        ];
    }

    protected function filename(): string
    {
        return 'PengaturanUmum_' . date('YmdHis');
    }
}