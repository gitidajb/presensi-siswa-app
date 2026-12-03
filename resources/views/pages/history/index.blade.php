@extends('layouts.app')

@php
    Carbon\Carbon::setLocale('id');
    $line = request()->line ?? 50;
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

 
    {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/v/dt/jszip-3.10.1/dt-2.1.3/b-3.1.1/b-colvis-3.1.1/b-html5-3.1.1/b-print-3.1.1/datatables.min.js"></script> --}}

    {{-- {!! $dataTable->scripts() !!} --}}

    <script>


        $(document).ready(function() {
            var dataTables = $("#datatable").DataTable({
                pageLength : '{{ $line }}',
                columns: [
                    { data: "nama_lengkap", name: "nama_lengkap", title: "NAMA", orderable: false, searchable: false, className: "td-name border" },
                    { data: "kelas", name: "kelas", title: "KLS", orderable: false, searchable: false, className: "border" },
                    { data: "absensi", name: "absensi", title: "H", orderable: false, searchable: false, className: "border text-center" },
                    { data: "alpa", name: "alpa", title: "A", orderable: false, searchable: false, className: "border text-center" },
                    { data: "izin", name: "izin", title: "I", orderable: false, searchable: false, className: "border text-center" },
                    { data: "sakit", name: "sakit", title: "S", orderable: false, searchable: false, className: "border text-center" },
                    { data: "lambat", name: "lambat", title: "L", orderable: false, searchable: false, className: "border text-center" },
                    { data: "lebih_awal", name: "lebih_awal", title: "PC", orderable: false, searchable: false, className: "border text-center" },
                    { data: "tepat_waktu", name: "tepat_waktu", title: "TW", orderable: false, searchable: false, className: "border text-center" },
                    { data: "tidak_absen_pulang", name: "tidak_absen_pulang", title: "TAP", orderable: false, searchable: false, className: "border text-center" },
                    { data: "total_jam_terlambat", name: "total_jam_terlambat", title: "TJT", orderable: false, searchable: false, className: "border" },
                    { data: "total_jam_lebih_awal", name: "total_jam_lebih_awal", title: "TJPC", orderable: false, searchable: false, className: "border" },
                ],
                dom: '<"top"B><"table-responsive"t><"grid grid-cols-12"<"col-span-12 lg:col-span-6 xl:col-span-6"p><"col-span-12 lg:text-right lg:mt-5 lg:col-span-6 xl:col-span-6"i>>',
                order: [[1, "asc"]],
                buttons: [
                    { extend: "copy", text: '<i class="fa fa-copy" aria-hidden="true"></i> Copy', className: "btn mt-2 btn-rounded btn-primary-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11] } },
                    { extend: "print", text: '<i class="fa fa-print" aria-hidden="true"></i> Print', className: "btn mt-2 btn-rounded btn-warning-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11] } },
                    { extend: "excel", text: '<i class="fa fa-file-excel" aria-hidden="true"></i> Download Excel', className: "btn mt-2 btn-rounded btn-success-soft mr-2", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11] } },
                    { extend: "pdf", text: '<i class="fa fa-file-pdf" aria-hidden="true"></i> Download Pdf', className: "btn mt-2 btn-rounded btn-danger-soft", exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11] } },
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
                $('.dataTable').addClass('table-striped');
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
            <form action="" method="get" id="filter_histoy" class="flex">
                <input type="hidden" name="lembaga" id="lembaga" value="{{$lembaga_aktif}}">
                <select onchange="this.form.submit()" name="line" id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                    <option value="5" {{ ($line == 5) ? 'selected' : ''  }}>5 Lines</option>
                    <option value="10" {{ ($line == 10) ? 'selected' : ''  }}>10 Lines</option>
                    <option value="25" {{ ($line == 25) ? 'selected' : ''  }}>25 Lines</option>
                    <option value="50" {{ ($line == 50) ? 'selected' : ''  }}>50 Lines</option>
                    <option value="100" {{ ($line == 100) ? 'selected' : ''  }}>100 Lines</option>
                    <option value="250" {{ ($line == 250) ? 'selected' : ''  }}>250 Lines</option>
                    <option value="500" {{ ($line == 500) ? 'selected' : ''  }}>500 Lines</option>
                    <option value="1000" {{ ($line == 1000) ? 'selected' : ''  }}>1000 Lines</option>
                </select>
                <select onchange="this.form.submit()" name="year" id="filter-year" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                    @for ($i = 2000; $i <= date('Y'); $i++)
                        <option value="{{$i}}" {{ ($i == $year) ? 'selected' : '' }}> Tahun {{ $i }} </option>
                    @endfor
                </select>

                <select onchange="this.form.submit()" name="kelas" id="kelas" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                    @foreach ($kelas as $item)
                        <option {{ ($item == request()->kelas) ? 'selected' : '' }} value="{{ $item }}">{{ $item }}</option>
                    @endforeach                    
                </select>
                
                <div class="dropdown inline-block mt-2 mr-2" data-tw-placement="bottom"> 
                    <button type="button" id="btn-dropdown-toggle" class="dropdown-toggle w-40 btn-rounded btn" aria-expanded="false" data-tw-toggle="dropdown"> 
                        {{ Carbon\Carbon::parse("$year-$startMonth")->translatedFormat('F') }} - {{ Carbon\Carbon::parse("$year-$endMonth")->translatedFormat('F') }}
                    </button>
                    <div class="dropdown-menu w-72">
                        <div class="dropdown-content">
                            <div class="flex">
                                <select name="start" id="start" class="form-control w-32 pr-3 mt-2 mr-2">
                                    @for ($i = 1; $i <= 12; $i++)
                                    <option {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists)) ? '' : 'disabled' }} value="{{str_pad($i, 2, '0', STR_PAD_LEFT)}}" {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists) && $i == $startMonth) ? 'selected' : '' }}> {{ Carbon\Carbon::parse("$year-$i")->translatedFormat('F') }} </option>
                                    @endfor
                                </select>
                                <select name="end" id="end" class="form-control w-32 pr-3 mt-2 mr-2">
                                    @for ($i = 1; $i <= 12; $i++)
                                    <option {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists)) ? '' : 'disabled' }} value="{{str_pad($i, 2, '0', STR_PAD_LEFT)}}" {{ (in_array(str_pad($i, 2, '0', STR_PAD_LEFT), $exists) && $i == $endMonth) ? 'selected' : '' }}> {{ Carbon\Carbon::parse("$year-$i")->translatedFormat('F') }} </option>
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

            

            
            <table id="datatable" class="table dataTable table-striped">
                <thead>
                    <tr role="row">
                        <th title="NAMA" data-dt-column="0" class="td-name border dt-orderable-none" rowspan="1" colspan="1" aria-label="NAMA"><span class="dt-column-title">NAMA</span><span class="dt-column-order"></span></th>
                        <th title="KLS" data-dt-column="1" class="border dt-orderable-none dt-ordering-desc" rowspan="1" colspan="1" aria-sort="descending" aria-label="KLS"><span class="dt-column-title">KLS</span><span class="dt-column-order"></span></th>
                        <th title="H" data-dt-column="2" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="H"><span class="dt-column-title">H</span><span class="dt-column-order"></span></th>
                        <th title="A" data-dt-column="3" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="A"><span class="dt-column-title">A</span><span class="dt-column-order"></span></th>
                        <th title="I" data-dt-column="4" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="I"><span class="dt-column-title">I</span><span class="dt-column-order"></span></th>
                        <th title="S" data-dt-column="5" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="S"><span class="dt-column-title">S</span><span class="dt-column-order"></span></th>
                        <th title="L" data-dt-column="6" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="L"><span class="dt-column-title">L</span><span class="dt-column-order"></span></th>
                        <th title="PC" data-dt-column="7" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="PC"><span class="dt-column-title">PC</span><span class="dt-column-order"></span></th>
                        <th title="TW" data-dt-column="8" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="TW"><span class="dt-column-title">TW</span><span class="dt-column-order"></span></th>
                        <th title="TAP" data-dt-column="9" class="border text-center dt-orderable-none" rowspan="1" colspan="1" aria-label="TAP"><span class="dt-column-title">TAP</span><span class="dt-column-order"></span></th>
                        <th title="TJT" data-dt-column="10" class="border dt-orderable-none" rowspan="1" colspan="1" aria-label="TJT"><span class="dt-column-title">TJT</span><span class="dt-column-order"></span></th>
                        <th title="TJPC" data-dt-column="11" class="border dt-orderable-none" rowspan="1" colspan="1" aria-label="TJPC"><span class="dt-column-title">TJPC</span><span class="dt-column-order"></span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $item)
                        <tr>
                            <td>
                                <div class="flex items-center">
                                    <a class="mr-2" href="{{route("history", Crypt::encrypt($item['nomor_induk_siswa']))}}{{'?year='.$year.'&start='.$startMonth.'&end='.$endMonth.'&lembaga='.$lembaga_aktif.'&kelas='.$kelas_aktif}}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt-text"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M14 8H8"/><path d="M16 12H8"/><path d="M13 16H8"/></svg>
                                    </a>
                                    <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                                        <img alt="Midone - HTML Admin Template" src="{{url($item['avatar'])}}">
                                    </div>
                                    <div class="ml-4 mr-auto">
                                        <div class="font-medium">{{$item['nama_lengkap']}}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{$item['kelas']}}</td>
                            <td>{{$item['summary']['h']}}</td>
                            <td>{{$item['summary']['a']}}</td>
                            <td>{{$item['summary']['i']}}</td>
                            <td>{{$item['summary']['s']}}</td>
                            <td>{{$item['summary']['l']}}</td>
                            <td>{{$item['summary']['pc']}}</td>
                            <td>{{$item['summary']['tw']}}</td>
                            <td>{{$item['summary']['tap']}}</td>
                            <td>{{secondsToTime($item['summary']['tjt'])}}</td>
                            <td>{{secondsToTime($item['summary']['tjpc'])}}</td>
                        </tr>
                    @endforeach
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