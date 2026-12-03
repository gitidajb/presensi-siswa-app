@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/select2/dist/css/select2.min.css') }}">
<style>
    /* filter daftar: dilipat di mobile (sama dengan student-sp-letter) */
    button.std-filter-toggle { display: none; }
    @media (max-width: 767.98px) {
        button.std-filter-toggle { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .std-filter-toggle .std-filter-chevron { transition: transform .2s ease; }
        .std-filter-toggle[aria-expanded="true"] .std-filter-chevron { transform: rotate(180deg); }
        #std-filter-body.std-filter-body { display: none; margin-top: .75rem; }
        #std-filter-body.std-filter-body.is-open { display: grid; }
    }
    /* select2 di dalam modal: tampil di atas modal & tinggi mengikuti form-control */
    .select2-container { z-index: 99999; }
    .select2-container .select2-selection--single { height: 38px; border-color: #e2e8f0; border-radius: 6px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }

    .vd-tabs { display: flex; gap: 6px; flex-wrap: wrap; border-bottom: 1px solid rgba(148,163,184,.3); padding-bottom: 0; }
    .vd-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; font-size: 13.5px; font-weight: 600; color: #64748b; background: transparent;
        border: 0; border-bottom: 3px solid transparent; margin-bottom: -1px; cursor: pointer; white-space: nowrap; transition: color .15s, border-color .15s; }
    .vd-tab:hover { color: #334155; }
    .vd-tab .vd-tab-dot { width: 8px; height: 8px; border-radius: 9999px; }
    .vd-tab .vd-count { min-width: 22px; padding: 1px 7px; border-radius: 9999px; font-size: 11px; font-weight: 700; text-align: center; background: rgba(148,163,184,.2); color: #475569; }
    .vd-tab.active { color: var(--tab-color); border-bottom-color: var(--tab-color); }
    .vd-tab.active .vd-count { background: var(--tab-color); color: #fff; }
</style>
@endsection

@section('js')
    <script src="{{ asset('library/select2/dist/js/select2.min.js') }}"></script>
    

    <script>window.vStatus = 'all';</script>
    {!! $dataTable->scripts() !!}
    <script>
        $(document).ready(function() {
            // ===== Filter show/hide (mobile) =====
            $('#btn-filter-toggle').on('click', function () {
                var open = $('#std-filter-body').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            // Ganti tab -> muat ulang tabel sesuai status
            $('#status-tabs').on('click', '.vd-tab', function() {
                $('#status-tabs .vd-tab').removeClass('active');
                $(this).addClass('active');
                window.vStatus = $(this).data('status');
                $('#datatable').DataTable().ajax.reload();
            });

            // Perbarui jumlah pada tab dari respons server (mengikuti filter yang aktif)
            $('#datatable').on('xhr.dt', function(e, settings, json) {
                if (json && json.counts) {
                    var totalSemua = 0;

                    $('#status-tabs .vd-count').each(function(index) {
                        // Tab pertama = "Semua" (jumlah semua status); tab lain = jumlah per status
                        if (index > 0) {
                            var n = Number(json.counts[$(this).data('count')]) || 0;
                            $(this).text(n);
                            totalSemua += n;
                        }
                    });

                    $('#status-tabs .vd-count').first().text(totalSemua);
                }
            });

            // Filter: ubah pilihan -> muat ulang tabel (nilainya dikirim lewat ajax.data di DataTable)
            $(document).on('change', '.dt-filter', function() {
                $('#datatable').DataTable().ajax.reload();
            });
            $(document).on('click', '#filter-reset', function() {
                $('.dt-filter').val('');
                $('#search').val('');
                $('#datatable').DataTable().search('').ajax.reload();
            });
        });

        function refreshList() { $('#datatable').DataTable().ajax.reload(null, false); }
    </script>

    <script>
        $(document).ready(function() {
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd);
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

        function hapus(id) {
            Swal.fire({
                title: 'Hapus Data?',
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'DELETE',
                        url: '{{ route("edu.student-violation.destroy", ":id") }}'.replace(':id', id),
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.status) {
                                $('#datatable').DataTable().ajax.reload();
                                Swal.fire('Terhapus!', response.message, 'success');
                            } else {
                                Swal.fire('Error!', response.message, 'error');
                            }
                        },
                        error: function(err) {
                            Swal.fire('Terjadi kesalahan!', err.responseJSON.message, 'error');
                        }
                    });
                }
            });
        }
    </script>

    @include($viewDir.'edit')
    @include($viewDir.'add')
    @include($viewDir.'delete')
    @include($viewDir.'show')

@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ $title }}
            </h2>
        </div>
    </div>
    <div class="box p-5 mt-5">
        <!-- Tombol show/hide filter: hanya tampil di mobile -->
        <button type="button" id="btn-filter-toggle" class="btn btn-outline-secondary std-filter-toggle" aria-expanded="false" aria-controls="std-filter-body">
            <span><i class="fa fa-filter mr-2"></i> Filter</span>
            <i class="fa fa-chevron-down std-filter-chevron"></i>
        </button>
        <div id="std-filter-body" class="std-filter-body grid grid-cols-12 gap-3">
            <div class="col-span-12 sm:col-span-6 lg:col-span-6">
                <label for="search" class="form-label text-xs">Cari Siswa</label>
                <input type="search" id="search" class="form-control" placeholder="Masukkan nama siswa kemudian enter">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-academic-year" class="form-label text-xs">Tahun Ajaran</label>
                <select id="filter-academic-year" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($academicYears as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-semester" class="form-label text-xs">Semester</label>
                <select id="filter-semester" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($semesters as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-class" class="form-label text-xs">Kelas</label>
                <select id="filter-class" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($classes as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-category" class="form-label text-xs">Jenis Pelanggaran</label>
                <select id="filter-category" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($filterCategories as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="select" class="form-label text-xs">Baris per halaman</label>
                <select name="" id="select" class="form-control">
                    <option value="10">10 Lines</option>
                    <option value="25">25 Lines</option>
                    <option value="50">50 Lines</option>
                    <option value="100">100 Lines</option>
                    <option value="250">250 Lines</option>
                    <option value="500">500 Lines</option>
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-reset" class="form-label text-xs">Hapus filter</label><br>
                <button type="button" id="filter-reset" class="btn btn-secondary"><i class="fa fa-undo mr-2"></i> Reset Filter</button>
            </div>
        </div>
    </div>

    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12">
            <div id="status-tabs" class="vd-tabs">
                @foreach($statuses as $key => $st)
                    <button type="button" class="vd-tab {{ $loop->first ? 'active' : '' }}" data-status="{{ $key }}" style="--tab-color: {{ $st[1] }}">
                        <span class="vd-tab-dot" style="background: {{ $st[1] }}"></span>
                        {{ $st[0] }}
                        <span class="vd-count" data-count="{{ $key }}">{{ $counts[$key] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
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