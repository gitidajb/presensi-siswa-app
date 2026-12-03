<?php

namespace App\DataTables\Sys;

use App\DataTables\GlobalConfigDatatable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class UsersDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $me      = auth()->user();
        $canEdit = $me->can('sys.users.edit');
        $canDel  = $me->can('sys.users.delete');

        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'name', 'roles', 'created_at'])
            ->addColumn('action', function ($row) use ($me, $canEdit, $canDel) {
                $isMain = isset($row->role->is_main) && $row->role->is_main == 1;
                $isSelf = (int) $row->id === (int) $me->id;

                $btnEdit = $canEdit
                    ? '<button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>'
                    : '';

                if (!$canDel) {
                    $btnDelete = '';
                } elseif ($isMain || $isSelf) {
                    $title = $isSelf ? 'Anda tidak dapat menghapus akun sendiri.' : 'User dengan role utama tidak dapat dihapus.';
                    $btnDelete = '<button disabled title="' . $title . '" class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm mr-2"><i class="fa fa-trash"></i></button>';
                } else {
                    $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                }

                return '<div class="flex justify-center items-center">' . $btnEdit . $btnDelete . '</div>';
            })
            ->addColumn('lembaga', function ($row) {
                return $row->schoolInstitution ? e($row->schoolInstitution->name) : null;
            })
            ->addColumn('gender', function ($row) {
                return match ($row->gender) {
                    'male'   => 'Laki-laki',
                    'female' => 'Perempuan',
                    default  => '-',
                };
            })
            ->addColumn('roles', function ($row) {
                return $row->role ? e($row->role->name) : null;
            })
            ->addColumn('name', function ($row) {
                return '<div class="flex items-center">
                <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                    <img alt="' . e($row->username) . '" src="' . e($row->avatar_url) . '">
                </div>
                <div class="ml-4 mr-auto">
                    <div class="font-medium">' . e($row->name) . '</div>
                    <div class="text-slate-500 text-xs">@' . e($row->username) . '</div>
                </div>
            </div>';
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // Pencarian sudah ditangani di query(); matikan pencarian bawaan yajra
            // supaya tidak ikut mencari kolom yang tidak ada di tabel users.
            ->filter(function () {
            })

            // ORDER COLUMN (tabel users tidak punya kolom "name")
            ->orderColumn('name', 'username $1')
            ->orderColumn('roles', 'role_id $1')
            ->orderColumn('gender', 'gender $1')
            ->orderColumn('status', 'status $1')
            ->orderColumn('created_at', 'created_at $1')
            ->orderColumn('email', 'email $1')
            ->orderColumn('phone_number', 'phone_number $1')

            ->setRowId('id');
    }

    public function query(User $model): QueryBuilder
    {
        $query = $model->newQuery()->with(['role', 'schoolInstitution', 'personnel']);


        if ($key = request()->input('search.value')) {
            // dibungkus satu grup agar filter lembaga & soft delete tidak terlewati
            $query->where(function ($q) use ($key) {
                $like = '%' . $key . '%';
                $q->where('users.username', 'ilike', $like)
                    ->orWhere('users.email', 'ilike', $like)
                    ->orWhere('users.phone_number', 'ilike', $like)
                    ->orWhere('users.status', 'ilike', $like)
                    ->orWhereHas('personnel', fn ($p) => $p->where('name', 'ilike', $like))
                    ->orWhereHas('role', fn ($r) => $r->where('name', 'ilike', $like));
            });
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
                'complete' => 'function() { $("#loading").addClass("hide"); }'
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'asc')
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
            Column::make('name'),
            Column::make('username'),
            Column::make('email'),
            Column::make('phone_number'),
            Column::make('roles'),
            Column::make('gender'),
            Column::make('status'),
            Column::make('created_at'),
        ];
    }

    protected function filename(): string
    {
        return 'Users_' . date('YmdHis');
    }
}