@extends('layouts.app')

@section('title')
    {{ ucfirst(segments()) }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
<style>
    /* baris filter di header adalah salinan header: matikan ikon sort & klik sort di baris ini */
    #datatable thead .filters th { cursor: default; }
    #datatable thead .filters th::before, #datatable thead .filters th::after,
    #datatable thead .filters .dt-column-order { display: none !important; }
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

    /* ===== Filter collapsible (mobile): default tersembunyi, tombol Filter untuk show/hide ===== */
    button.att-filter-toggle { display: none; }
    @media (max-width: 767.98px) {
        button.att-filter-toggle { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .att-filter-toggle .att-filter-chevron { transition: transform .2s ease; }
        .att-filter-toggle[aria-expanded="true"] .att-filter-chevron { transform: rotate(180deg); }
        #filter-body.att-filter-body { display: none; margin-top: .75rem; }
        #filter-body.att-filter-body.is-open { display: grid; }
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
            // ===== Filter show/hide (mobile) =====
            $('#btn-filter-toggle').on('click', function() {
                var open = $('#filter-body').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            // Filter tahun ajaran, semester, kelas, start_date - end_date
            var defaults = {
                year: @json($activeAcademicYearId),
                semester: @json($activeSemesterId),
                start: @json(date('Y-m-01')),
                end: @json(date('Y-m-d'))
            };
            var $year = $('#input-filter-academic_year_id'), $semester = $('#input-filter-semester_id'),
                $class = $('#input-filter-class_id'), $start = $('#input-filter-start_date'), $end = $('#input-filter-end_date');

            function formatDate(v) {
                if (!v) return '';
                return new Date(v + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
            }
            function updateRangeText() {
                var s = $start.val(), e = $end.val(), text;
                if (s || e) {
                    text = (s ? formatDate(s) : 'Awal bulan') + ' - ' + (e ? formatDate(e) : 'Hari ini');
                } else if ($year.val() || $semester.val()) {
                    text = 'Seluruh periode terpilih';
                } else {
                    text = @json($thisMounth);
                }
                $('#summary-range').text(text);
            }
            function readFilters() {
                return { year: $year.val(), semester: $semester.val(), cls: $class.val(), start: $start.val(), end: $end.val() };
            }
            function writeFilters(f) {
                $year.val(f.year); $semester.val(f.semester); $class.val(f.cls); $start.val(f.start); $end.val(f.end);
                applyDateLimits();
            }
            // batas input tanggal: End Date tidak boleh sebelum Start Date
            function applyDateLimits() {
                $start.attr('max', $end.val() || '');
                $end.attr('min', $start.val() || '');
            }
            // pesan error bila filter tidak valid, string kosong bila valid
            function validate() {
                var s = $start.val(), e = $end.val();
                if (s && e && e < s) return 'End Date harus sama dengan atau setelah Start Date.';
                return '';
            }
            var lastValid = readFilters();

            $('#input-filter-academic_year_id, #input-filter-semester_id, #input-filter-class_id, #input-filter-start_date, #input-filter-end_date').on('change', function() {
                var msg = validate();
                if (msg) {
                    $('#filter-error').text(msg).removeClass('hidden');
                    writeFilters(lastValid);        // kembalikan ke nilai valid terakhir
                    return;
                }
                $('#filter-error').addClass('hidden').text('');
                lastValid = readFilters();
                applyDateLimits();
                updateRangeText();
                $('#datatable').DataTable().draw();
            });
            $('#btn-filter-reset').on('click', function() {
                // kembali ke nilai default: tahun ajaran & semester aktif, awal bulan ini s/d hari ini
                writeFilters({ year: defaults.year, semester: defaults.semester, cls: '', start: defaults.start, end: defaults.end });
                clearTimeout(keywordTimer); $keyword.val(''); lastKeyword = '';
                $('#filter-error').addClass('hidden').text('');
                lastValid = readFilters();
                updateRangeText();
                $('#datatable').DataTable().draw();
            });
            // pencarian siswa: otomatis setelah berhenti mengetik, atau langsung dengan Enter
            var $keyword = $('#input-filter-keyword'), keywordTimer = null, lastKeyword = '';
            function searchKeyword() {
                var v = $.trim($keyword.val());
                if (v === lastKeyword) return;
                lastKeyword = v;
                $('#datatable').DataTable().draw();
            }
            $keyword.on('input', function() {
                clearTimeout(keywordTimer);
                keywordTimer = setTimeout(searchKeyword, 400);
            }).on('keydown', function(e) {
                if (e.which === 13) { clearTimeout(keywordTimer); searchKeyword(); }
            });
            applyDateLimits();
            updateRangeText();

            // jumlah baris + rapikan toolbar tabel
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
                // klik pada input/select di baris filter tidak boleh memicu sorting
                $('#datatable thead .filters th').off('.DT').on('click', function(e) { e.stopPropagation(); });
                $('#select').change(function() {
                    $('#datatable').DataTable().page.len($(this).val()).draw();
                });
                $('.dataTable').addClass('table-striped');
            });
        })
    </script>

@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Ringkasan Presensi Siswa
            </h2>
            <div class="text-gray-600" id="summary-range"> {{ $thisMounth }} </div>
        </div>
    </div>

    <!-- BEGIN: Filter -->
    <div class="box p-5 mt-5">
        <!-- Tombol show/hide filter: hanya tampil di mobile -->
        <button type="button" id="btn-filter-toggle" class="btn btn-outline-secondary att-filter-toggle" aria-expanded="false" aria-controls="filter-body">
            <span><i class="fa fa-filter mr-2"></i> Filter</span>
            <i class="fa fa-chevron-down att-filter-chevron"></i>
        </button>
        <div id="filter-body" class="att-filter-body grid grid-cols-12 gap-3">
            <div class="col-span-12 sm:col-span-6 lg:col-span-8">
                <label class="form-label" for="input-filter-keyword">Cari Siswa</label>
                <input type="search" id="input-filter-keyword" class="form-control" placeholder="Nama / NIK / NISN / NIPD / Kode kartu (RFID)" autocomplete="off">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-4">
                <label class="form-label" for="input-filter-class_id">Kelas</label>
                <select id="input-filter-class_id" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-academic_year_id">Tahun Ajaran</label>
                <select id="input-filter-academic_year_id" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($year->id == $activeAcademicYearId)>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-semester_id">Semester</label>
                <select id="input-filter-semester_id" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($semester->id == $activeSemesterId)>{{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-start_date">Start Date</label>
                <input type="date" id="input-filter-start_date" class="form-control" value="{{ date('Y-m-01') }}">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-end_date">End Date</label>
                <input type="date" id="input-filter-end_date" class="form-control" value="{{ date('Y-m-d') }}">
            </div>

            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="select">Baris</label>
                <select name="" id="select" class="form-control">
                    <option value="10">10 Baris</option>
                    <option value="25">25 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="250">250 Baris</option>
                    <option value="500">500 Baris</option>
                    <option value="1000">1000 Baris</option>
                </select>
            </div>

            <div class="col-span-12 sm:col-span-6 lg:col-span-2 flex items-end">
                <button type="button" id="btn-filter-reset" class="btn btn-secondary w-full">Reset</button>
            </div>
            <div class="col-span-12">
                <div id="filter-error" class="text-danger hidden"></div>
            </div>
        </div>
    </div>
    <!-- END: Filter -->
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible mb-0 pb-0" >
            <div class="grid grid-cols-12 gap-6">
                <div class="lg:col-span-6 col-span-12">
                    <div class="sm:float-left lg:p-3 sm:bg-slate-100">
                        <table>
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
                        </table>
                    </div>
                </div>
                <div class="lg:col-span-6 col-span-12">
                    <div class="sm:float-right lg:p-3 sm:bg-slate-100">
                        <table>
                            <tr>
                                <th colspan="4" class="text-left">KTERANGAN</th>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* H </td><td class="px-3"> : Hadir</td>
                                <td class="p-0 text-success" style="width: 50px">* TAP </td><td class="p-0"> : Tidak Absen Pulang</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* A </td><td class="px-3"> : Alpa</td>
                                <td class="p-0 text-success" style="width: 50px">* LA </td><td class="p-0"> : Lebih Awal</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* I </td><td class="px-3"> : Izin</td>
                                <td class="p-0 text-success" style="width: 50px">* TW </td><td class="p-0"> : Tepat Waktu</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* S </td><td class="px-3"> : Sakit</td>
                                <td class="p-0 text-success" style="width: 50px">* TJT </td><td class="p-0"> : Total Jam Terlambat</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* L </td><td class="px-3"> : Lambat</td>
                                <td class="p-0 text-success" style="width: 50px">* TJLA </td><td class="p-0"> : Total Jam Lebih Awal</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-success" style="width: 20px">* B </td><td class="px-3"> : Bebas</td>
                                <td class="p-0 text-success" style="width: 50px"></td><td class="p-0"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>


@endsection