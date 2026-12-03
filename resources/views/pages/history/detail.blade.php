@extends('layouts.app')

@php
    Carbon\Carbon::setLocale('id');
    $line = request()->line ?? 10;
    $year = request()->year ?? date('Y');
    $month = request()->month ?? date('m', strtotime('-1 month'));
        
    if (!is_numeric($year)) {
        $year = date('Y');
    }

    if (!is_numeric($line)) {
        $line = 10;
    }

    $startMonth = request()->start ?? date('m', strtotime('-1 month'));
    $endMonth = request()->end ?? date('m', strtotime('-1 month'));

    if ($range['start']) {
        $startMonth = $range['start'];    
    } 

    if ($range['end']) {
        $endMonth = $range['end'];    
    }

@endphp

@section('title')
    {{ ucfirst(segments()) }} {{ date('d').'-'.$month.'-'.$year }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">

{{-- <link href="https://cdn.datatables.net/v/dt/jszip-3.10.1/dt-2.1.3/b-3.1.1/b-colvis-3.1.1/b-html5-3.1.1/b-print-3.1.1/datatables.min.css" rel="stylesheet"> --}}
{{-- 
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/dataTables.bootstrap5.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/responsive.bootstrap5.min.css')}}"> 
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/buttons.bootstrap5.min.css')}}">
--}}
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">

<style>
    .table-overflow-x{ border-top: solid 1px #e5e7eb; overflow-x: auto; }
    .hide{display: none}
    .dt-paging-button {
        display: inline-flex;
        cursor: pointer;
        align-items: center;
        margin: 0 5px;
        border-radius: 9999px;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-width: 1px;
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
        font-weight: 500;
        --tw-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --tw-shadow-colored: 0 1px 2px 0 var(--tw-shadow-color);
        box-shadow: var(--tw-ring-offset-shadow, 0 0 #0000), var(--tw-ring-shadow, 0 0 #0000), var(--tw-shadow);
        transition-property: color, background-color, border-color, fill, stroke, opacity, box-shadow, transform, filter, -webkit-text-decoration-color, -webkit-backdrop-filter;
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter, -webkit-text-decoration-color, -webkit-backdrop-filter;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        transition-duration: 200ms;
    }
    .ellipsis{
        letter-spacing: 5px; 
        font-size: 25px;
    }
    .dt-paging-button.current{
        --tw-border-opacity: 1;
        border-color: rgb(var(--color-orange) / var(--tw-border-opacity));
        --tw-bg-opacity: 1;
        background-color: rgb(var(--color-orange) / var(--tw-bg-opacity));
        --tw-text-opacity: 1;
        color: rgb(var(--color-slate-900) / var(--tw-text-opacity));
    }
    .dt-paging-button.disabled{
            border-color: rgb(var(--color-dark) / var(--tw-border-opacity));
        --tw-border-opacity: 0.05;
        background-color: rgb(var(--color-dark) / var(--tw-bg-opacity));
        --tw-bg-opacity: 0.2;
        --tw-text-opacity: 1;
        color: rgb(var(--color-dark) / var(--tw-text-opacity));
        cursor: not-allowed;
    }
    .dt-buttons, .dt-paging{
        margin: 20px 0;
    } 
    /* .dataTable tr td{
        padding: 0.5rem !important;
    }
    .dataTable tr th{
        padding: 0.5rem !important;
    }
    .dataTable tr .td-name{
        padding: 0 0.5rem !important;
    } */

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

    <script>


        $(document).ready(function() {
            var dataTables = $("#datatable").DataTable({
                pageLength : '{{ (request()->line == 10 || !request()->line) ? "10" : request()->line  }}',
                columns: [
                    // { data: "no", name: "no", title: "NO", orderable: false, searchable: false, className: "td-name border" },
                    { data: "tangal", name: "tangal", title: "TANGGAL", orderable: false, searchable: false, className: "td-name border" },
                    { data: "absensi", name: "absensi", title: "H", orderable: false, searchable: false, className: "border text-center" },
                    { data: "alpa", name: "alpa", title: "A", orderable: false, searchable: false, className: "border text-center" },
                    { data: "izin", name: "izin", title: "I", orderable: false, searchable: false, className: "border text-center" },
                    { data: "sakit", name: "sakit", title: "S", orderable: false, searchable: false, className: "border text-center" },
                    { data: "lambat", name: "lambat", title: "L", orderable: false, searchable: false, className: "border text-center" },
                    { data: "masuk", name: "masuk", title: "MASUK", orderable: false, searchable: false, className: "border text-center" },
                    { data: "keluar", name: "keluar", title: "KELUAR", orderable: false, searchable: false, className: "border text-center" },
                    { data: "keterlambatan", name: "keterlambatan", title: "KETERLAMBATAN", orderable: false, searchable: false, className: "border text-center" },
                    { data: "lebih_awal", name: "lebih_awal", title: "LEBIH AWAL", orderable: false, searchable: false, className: "border" },
                    { data: "keterangan", name: "keterangan", title: "KETERANGAN", orderable: false, searchable: false, className: "border" },
                ],
                dom: '<"top"B><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"p><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>',
                order: false,
                buttons: [
                    { extend: "copy", text: '<i class="fa fa-copy" aria-hidden="true"></i> Copy', className: "btn mt-2 btn-rounded btn-primary-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10] } },
                    { extend: "print", text: '<i class="fa fa-print" aria-hidden="true"></i> Print', className: "btn mt-2 btn-rounded btn-warning-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10] } },
                    { extend: "excel", text: '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel', className: "btn mt-2 btn-rounded btn-success-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10] } },
                    { extend: "pdf", text: '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf', className: "btn mt-2 btn-rounded btn-danger-soft", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10] } },
                ],
                searching: true,
                lengthChange: true,
                info: true,
                language: { paginate: { next: "&raquo;", previous: "&laquo;", first: "&lt;", last: "&gt;" } },
            });

            var select = $('#form-select').html();
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#form-select').html('');
            setTimeout(() => {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(select)
            }, 1000);
        })

        function montPickers(){
            var line = '{{$line}}';
            var y = '{{$year}}';
            var start = $('#start').val();
            var end = $('#end').val();
            var lembaga = $('#lembaga').val();
            var kelas = $('#kelas').val();

            window.location.href = '?line='+line+'&year='+y+'&start='+start+'&end='+end+'&lembaga='+lembaga+'&kelas='+kelas;
        }
    </script>

@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ ucfirst(segments()) }}
            </h2>
            <div class="text-gray-600 "> {{ Carbon\Carbon::parse($year.'-'.$startMonth)->translatedFormat('F Y') }} - {{ Carbon\Carbon::parse($year.'-'.$endMonth)->translatedFormat('F Y') }} </div>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div id="form-select" class="hide">
            <form action="" method="get" class="flex">
                <input type="hidden" name="lembaga" id="lembaga" value="{{$lembaga_aktif}}">
                <input type="hidden" name="kelas" id="kelas" value="{{$kelas_aktif}}">
                <select onchange="this.form.submit()" name="line" id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                    <option value="5" {{ (request()->line == 5) ? 'selected' : ''  }}>5 Lines</option>
                    <option value="10" {{ (request()->line == 10 || !request()->line) ? 'selected' : ''  }}>10 Lines</option>
                    <option value="25" {{ (request()->line == 25) ? 'selected' : ''  }}>25 Lines</option>
                    <option value="50" {{ (request()->line == 50) ? 'selected' : ''  }}>50 Lines</option>
                    <option value="100" {{ (request()->line == 100) ? 'selected' : ''  }}>100 Lines</option>
                    <option value="250" {{ (request()->line == 250) ? 'selected' : ''  }}>250 Lines</option>
                    <option value="500" {{ (request()->line == 500) ? 'selected' : ''  }}>500 Lines</option>
                    <option value="1000" {{ (request()->line == 1000) ? 'selected' : ''  }}>1000 Lines</option>
                </select>
                <select onchange="this.form.submit()" name="year" id="filter-year" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                    @for ($i = 2000; $i <= date('Y'); $i++)
                        <option value="{{$i}}" {{ ($i == $year) ? 'selected' : '' }}> Tahun {{ $i }} </option>
                    @endfor
                </select>
                
                <div class="dropdown inline-block mt-2 mr-2" data-tw-placement="bottom"> 
                    <button type="button" id="btn-dropdown-toggle" class="dropdown-toggle btn-rounded btn" aria-expanded="false" data-tw-toggle="dropdown"> 
                        {{ Carbon\Carbon::parse("$year-$startMonth")->translatedFormat('F') }} - {{ Carbon\Carbon::parse("$year-$endMonth")->translatedFormat('F') }}
                    </button>
                    <div class="dropdown-menu w-72">
                        <div class="dropdown-content">
                            <div class="flex">
                                <select name="start" id="start" class="form-control w-32 pr-3 mt-2 mr-2">
                                    @for ($i = 1; $i <= 12; $i++)
                                    <option {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists)) ? '' : 'disabled' }} value="{{str_pad($i, 2, '0', STR_PAD_LEFT)}}" {{ ($i == $startMonth) ? 'selected' : '' }}> {{ Carbon\Carbon::parse("$year-$i")->translatedFormat('F') }} </option>
                                    @endfor
                                </select>
                                <select name="end" id="end" class="form-control w-32 pr-3 mt-2 mr-2">
                                    @for ($i = 1; $i <= 12; $i++)
                                    <option {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists)) ? '' : 'disabled' }} value="{{str_pad($i, 2, '0', STR_PAD_LEFT)}}" {{ ($i == $endMonth) ? 'selected' : '' }}> {{ Carbon\Carbon::parse("$year-$i")->translatedFormat('F') }} </option>
                                    @endfor
                                </select>
                            </div>
                            <div class="flex mt-3 float-right">
                                <button class="btn btn-secondary">Batal</button>
                                <button onclick="montPickers()" class="btn btn-primary ml-2">Simpan</button>
                            </div>
                            <br><br><br>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        


        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            @if ($data)
                <div class="float-right text-right mt-3"> 
                    <h2 class="intro-y text-xl font-medium">
                        {{ $data['nama_lengkap'] }}
                    </h2>
                    <div class="text-gray-600 "> (NIS) {{ $data['nomor_induk_siswa'] }} </div>
                    <div class="text-gray-600 font-medium text-lg"> {{ $data['kelas'] }} </div>
                </div>
                <br>
            @endif

            <table id="datatable" class="table dataTable table-stripeds">
                <tbody>
                    @php
                        $no = 1;
                    @endphp
                    @if ($data)
                        @foreach ($data['absensi'] as $key => $item)
                            @if ($item['status'] == "Libur")
                                <tr class="text-danger"> 
                                    <td>{{ Carbon\Carbon::parse($item['date'])->translatedFormat('l d F Y') }}</td>
                                    <td>LIBUR</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            @else
                                <tr> 
                                    <td>{{ Carbon\Carbon::parse($item['date'])->translatedFormat('l d F Y') }}</td>
                                    <td>{!! $item['h'] == false ? '' : '✓' !!}</td>
                                    <td>{!! $item['a'] == false ? '' : '✓' !!}</td>
                                    <td>{!! $item['i'] == false ? '' : '✓' !!}</td>
                                    <td>{!! $item['s'] == false ? '' : '✓' !!}</td>
                                    <td>{!! $item['l'] == false ? '' : '✓' !!}</td>
                                    <td>{{$item['masuk']}}</td>
                                    <td>{{$item['keluar']}}</td>
                                    <td>{{$item['keterlambatan']}}</td>
                                    <td>{{$item['lebih_awal']}}</td>
                                    <td>
                                        @if (array_key_exists('dokumen', $item))
                                            @if ($item['dokumen'])
                                                {!! '<a target="_blank" href="'.$item['dokumen'].'"><i class="fa fa-link"></i> '.$item['keterangan'].'</a>' !!}
                                            @else
                                                {{$item['keterangan']}}
                                            @endif
                                        @else
                                            {{$item['keterangan']}}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
        <!-- END: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible mb-0 pb-0" >
            <div class="grid grid-cols-12 gap-6">
                <div class="lg:col-span-6 col-span-12">
                    
                </div>
                <div class="lg:col-span-6 col-span-12">
                    <div class="sm:float-right lg:p-3 sm:bg-slate-100">

                        <table>
                            <tr>
                                <th colspan="4" class="text-left">KTERANGAN</th>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* H </td><td class="p-0"> : Hadir</td>
                                <td class="p-0 text-success" style="width: 50px">* TAP </td><td class="p-0"> : Tidak Absen Pulang</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* A </td><td class="p-0"> : Alpa</td>
                                <td class="p-0 text-success" style="width: 50px">* PC </td><td class="p-0"> : Lebih Awal</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* I </td><td class="p-0"> : Izin</td>
                                <td class="p-0 text-success" style="width: 50px">* TW </td><td class="p-0"> : Tepat Waktu</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* S </td><td class="p-0"> : Sakit</td>
                                <td class="p-0 text-success" style="width: 50px">* TJT </td><td class="p-0"> : Total Jam Terlambat</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 50px">* L </td><td class="p-0"> : Lambat</td>
                                <td class="p-0 text-success" style="width: 50px">* TJPC </td><td class="p-0"> : Total Jam Lebih Awal</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>


@endsection