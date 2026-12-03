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
            var select = '';
            // $('#form-select').html();
            // var select = $('#form-select').html();
            var btnAdd = '';
            $('#form-select').html('');
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd+select+'<input type="search" id="search" class="form-control form-control-rounded w-56 pr-3 mt-2 mr-2" placeholder="Search then press enter">')
                $("#search").keypress(function(e) {
                    if (e.which === 13) {
                        var val = $(this).val()
                        $('#datatable').DataTable().search(val).draw() ;
                    }
                });
                $('#select').change(function() {
                    $('#datatable').DataTable().page.len($(this).val()).draw();  // Update the page length
                })
            });
        })
    </script>

    @include($viewDir.'edit')

@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ $title }}
            </h2>
            <div class="mt-3">
                @include($viewDir . 'partials.tabs', ['active' => 'regular'])
            </div>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div id="form-select" class="hidden">
            <select name="" id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                <option value="10">10 Lines</option>
                <option value="25">25 Lines</option>
                <option value="50">50 Lines</option>
                <option value="100">100 Lines</option>
                <option value="250">250 Lines</option>
                <option value="500">500 Lines</option>
            </select>
            
        </div>
        <!-- BEGIN: Data List -->
        {{-- {{ print_r(session('lembaga')) }} --}}
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
    </div>

</div>


@endsection