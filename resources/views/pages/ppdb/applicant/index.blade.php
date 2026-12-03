@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
@endsection

@section('js')
    {!! $dataTable->scripts() !!}
    <script>
        $(document).ready(function() {
            var select = $('#form-select').html();
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#form-select').html('');
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(select + '<select id="filter-status" class="form-control form-control-rounded w-48 mt-2 mr-2"><option value="">Semua Status</option>@foreach($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><input type="search" id="search" class="form-control form-control-rounded w-56 pr-3 mt-2 mr-2" placeholder="Cari nama, NIK, HP, sekolah">');
                $('#search').on('keypress', function(e) {
                    if (e.which === 13) $('#datatable').DataTable().search($(this).val()).draw();
                });
                $('#filter-status').on('change', function() {
                    $('#datatable').DataTable().ajax.url('{{ route($route) }}?status=' + encodeURIComponent($(this).val())).load();
                });
                $('#select').change(function() {
                    $('#datatable').DataTable().page.len($(this).val()).draw();
                });
            });
        });
    </script>

    @include($viewDir.'show')
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">{{ $title }}</h2>
            <p class="text-slate-500 text-sm mt-1">Data calon peserta didik yang telah mengirimkan formulir pendaftaran SPMB.</p>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div id="form-select" class="hidden">
            <select id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                <option value="10">10 Lines</option><option value="25">25 Lines</option><option value="50">50 Lines</option><option value="100">100 Lines</option><option value="250">250 Lines</option><option value="500">500 Lines</option>
            </select>
        </div>
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
    </div>
</div>
@endsection
