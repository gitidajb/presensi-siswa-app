@extends('layouts.app')

@section('title')
    {{ ucfirst(segments()) }} {{ $thisMounth }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
<style>
    #koreksi-confirmation-modal {
        z-index: 999 !important;
    }
    @media (min-width: 640px){
        .sm\:float-left{
            float: left;
        }
        .sm\:float-right{
            float: right;
        }
        .sm\:bg-slate-100{
            --tw-bg-opacity: 1;
            background-color: rgb(var(--color-slate-100) / var(--tw-bg-opacity));
        }
        .lg\:p-3{
            padding: 0.75rem;
        }
    }
</style>
@endsection

@section('js')
    <script src="{{ asset('library/bootstrap/dist/js/bootstrap.min.js') }}"></script>

    <script src="{{ asset('library/selectric/public/jquery.selectric.min.js') }}"></script>
    <script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>

    {!! $dataTable->scripts() !!}

    <script>

        $(document).ready(function() {
            var select = $('#form-select').html();
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#form-select').html('');
            setTimeout(() => {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(select)
                $("#search").keypress(function(e) {
                    if (e.which === 13) {
                        var val = $(this).val()
                        $('#datatable').DataTable().search(val).draw() ;
                    }
                });
                $('#select').change(function() {
                    $('#datatable').DataTable().page.len($(this).val()).draw();  // Update the page length
                })
                $('.dataTable').addClass('table-striped');
            }, 1000);
        })
    </script>

    @include('pages.std.attendance.koreksi')
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ ucfirst(segments()) }}
            </h2>
            <div class="text-gray-600 "> {{ $thisMounth }} </div>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div id="form-select" class="hide">
            <select name="" id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                <option value="10">10 Lines</option>
                <option value="25">25 Lines</option>
                <option value="50">50 Lines</option>
                <option value="100">100 Lines</option>
                <option value="250">250 Lines</option>
                <option value="500">500 Lines</option>
                <option value="1000">1000 Lines</option>
            </select>
        </div>
        
        


        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <div class="float-right text-right mt-3"> 
                <h2 class="intro-y text-xl font-medium">
                    {{ $siswa->name }}
                </h2>
                <div class="text-gray-600 "> (NISN) {{ $siswa->nisn }}, (NIPD) {{ $siswa->nipd }} </div>
                <div class="text-gray-600 font-medium text-lg"> {{ $siswa->class_name ?? '-' }} </div>
            </div>
            <br>
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible mb-0 pb-0" >
            <div class="grid grid-cols-12 gap-6">
                <div class="lg:col-span-6 col-span-12"></div>
                <div class="lg:col-span-6 col-span-12">
                    <div class="sm:float-right lg:p-3 sm:bg-slate-100">
                        <table class="teble-note">
                            <tr>
                                <th colspan="4" class="text-left">CATATAN</th>
                            </tr>
                            <tr>
                                <td>Tanggal</td> <td>: {{ $thisMounth }}</td>
                            </tr>
                            <tr>
                                <td>Hari Aktif</td> <td> : Terdapat <b class="text-success">{{ activeDaysInThisMonth() }}</b> Hari Aktif </td>
                            </tr>
                            <tr>
                                <td>Hari Libur</td> <td> : @if(date('d')-activeDaysInThisMonth() != 0 ) Terdapat <b class="text-success">{{ date('d')-activeDaysInThisMonth() }}</b> Hari Libur @else Tidak ada hari libur @endif </td>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-left">KTERANGAN</th>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* H </td><td class="p-0"> : Hadir</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* A </td><td class="p-0"> : Alpa</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* I </td><td class="p-0"> : Izin</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* S </td><td class="p-0"> : Sakit</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* L </td><td class="p-0"> : Lambat</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* B </td><td class="p-0"> : Bebas</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
            </div>
        </div>

    </div>

</div>


@endsection