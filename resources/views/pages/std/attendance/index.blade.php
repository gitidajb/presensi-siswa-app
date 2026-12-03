@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/select2/dist/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
<style>
    #koreksi-confirmation-modal {
        z-index: 999 !important;
    }
    /* baris filter di header adalah salinan header: matikan ikon sort & klik sort di baris ini */
    #datatable thead .filters th { cursor: default; }
    #datatable thead .filters th::before, #datatable thead .filters th::after,
    #datatable thead .filters .dt-column-order { display: none !important; }

    /* select2 di dalam modal: tampil di atas modal & tinggi mengikuti form-control */
    .select2-container { z-index: 99999; }
    .select2-container .select2-selection--single { height: 38px; border-color: #e2e8f0; border-radius: 6px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }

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
    <script src="{{ asset('library/select2/dist/js/select2.min.js') }}"></script>
    <script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>

    {!! $dataTable->scripts() !!}

    <script>
        // Tampilkan kolom form sesuai status (prefix: add | edit)
        function attToggle(prefix) {
            var status = $('#input-' + prefix + '-status').val();
            var hasTime = (status === 'Hadir' || status === 'Lambat' || status === 'Toleransi');
            var hasDoc  = (status === 'Izin' || status === 'Sakit');
            $('#' + prefix + '-time-group').toggleClass('hidden', !hasTime);
            $('#' + prefix + '-document-group').toggleClass('hidden', !hasDoc);
            $('#' + prefix + '-note-required').toggleClass('hidden', !hasDoc);
            if (!hasTime) { $('#input-' + prefix + '-check_in, #input-' + prefix + '-check_out').val(''); }
            if (!hasDoc)  { $('#input-' + prefix + '-document').val(''); }
        }

        // Tampilkan pesan error dari server (422 validasi / 500 umum) pada modal terkait
        function attShowErrors(prefix, err) {
            var json = err.responseJSON || {};
            if (json.errors) {
                $.each(json.errors, function(key, value) { $('.err-' + prefix + '-' + key).text(value[0]); });
            } else {
                $('.err-' + prefix + '-general').text(json.message || 'Terjadi kesalahan pada server.');
            }
        }

        $(document).ready(function() {
            // ===== Filter show/hide (mobile) =====
            $('#btn-filter-toggle').on('click', function() {
                var open = $('#filter-body').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            // ===== Filter: tanggal (tunggal), kelas, status, keyword; tahun ajaran / semester / start_date - end_date bila inputnya dipakai =====
            var defaults = {
                year: @json($activeAcademicYearId),
                semester: @json($activeSemesterId),
                start: @json($today),
                end: @json($today),
                date: @json($today)
            };
            var $year = $('#input-filter-academic_year_id'), $semester = $('#input-filter-semester_id'),
                $class = $('#input-filter-class_id'), $status = $('#input-filter-status'),
                $start = $('#input-filter-start_date'), $end = $('#input-filter-end_date'),
                $date = $('#input-filter-date');

            function formatDate(v) {
                if (!v) return '';
                return new Date(v + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
            }
            function updateRangeText() {
                var s = $start.val(), e = $end.val(), d = $date.val(), text;
                if (d) {
                    text = formatDate(d);   // tanggal tunggal: start / end diabaikan
                } else if (s || e) {
                    text = (s && e && s === e) ? formatDate(s) : (s ? formatDate(s) : 'Awal bulan') + ' - ' + (e ? formatDate(e) : 'Hari ini');
                } else if ($year.val() || $semester.val()) {
                    text = 'Seluruh periode terpilih';
                } else {
                    text = 'Awal bulan ini - hari ini';
                }
                $('#attendance-range').text(text);
            }
            function readFilters() {
                return { year: $year.val(), semester: $semester.val(), cls: $class.val(), status: $status.val(), start: $start.val(), end: $end.val(), date: $date.val() };
            }
            function writeFilters(f) {
                $year.val(f.year); $semester.val(f.semester); $class.val(f.cls); $status.val(f.status); $start.val(f.start); $end.val(f.end); $date.val(f.date);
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

            $('#input-filter-academic_year_id, #input-filter-semester_id, #input-filter-class_id, #input-filter-status, #input-filter-start_date, #input-filter-end_date, #input-filter-date').on('change', function() {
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
                // kembali ke default: tahun ajaran & semester aktif, hari ini
                writeFilters({ year: defaults.year, semester: defaults.semester, cls: '', status: '', start: defaults.start, end: defaults.end, date: defaults.date });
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

            // ===== Toolbar tabel: tombol tambah + jumlah baris =====
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Tambah Absensi </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd);
                $('#select').change(function() {
                    $('#datatable').DataTable().page.len($(this).val()).draw();
                });
                $('.dataTable').addClass('table-striped');
            });
        });
    </script>

    @include($viewDir.'add')
    @include($viewDir.'edit')
    @include($viewDir.'delete')
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ $title }}
            </h2>
            <div class="text-gray-600" id="attendance-range">{{ $todayText }}</div>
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
            <div class="col-span-12 sm:col-span-6 lg:col-span-10">
                <label class="form-label" for="input-filter-keyword">Cari Siswa</label>
                <input type="search" id="input-filter-keyword" class="form-control" placeholder="Nama / NIK / NISN / NIPD / Kode kartu (RFID)" autocomplete="off">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-date">Tanggal</label>
                <input type="date" id="input-filter-date" class="form-control" value="{{ $today }}">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-class_id">Kelas</label>
                <select id="input-filter-class_id" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-status">Status</label>
                <select id="input-filter-status" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($filterStatuses as $status)
                        <option value="{{ $status }}">{{ $status }}</option>
                    @endforeach
                </select>
            </div>
        
            {{-- <div class="col-span-12 sm:col-span-6 lg:col-span-2">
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
                <input type="date" id="input-filter-start_date" class="form-control" value="{{ $today }}">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="input-filter-end_date">End Date</label>
                <input type="date" id="input-filter-end_date" class="form-control" value="{{ $today }}">
            </div> --}}

            <div class="col-span-12 sm:col-span-6 lg:col-span-2">
                <label class="form-label" for="select">Baris</label>
                <select name="" id="select" class="form-control">
                    <option value="10">10 Baris</option>
                    <option value="25">25 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="250">250 Baris</option>
                    <option value="500">500 Baris</option>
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
    </div>
</div>
@endsection