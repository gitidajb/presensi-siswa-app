@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<style>
    button.std-filter-toggle { display: none; }
    @media (max-width: 767.98px) {
        button.std-filter-toggle { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .std-filter-toggle .std-filter-chevron { transition: transform .2s ease; }
        .std-filter-toggle[aria-expanded="true"] .std-filter-chevron { transform: rotate(180deg); }
        #std-filter-body.std-filter-body { display: none; margin-top: .75rem; }
        #std-filter-body.std-filter-body.is-open { display: grid; }
    }
</style>

@endsection

@section('js')
    

    {!! $dataTable->scripts() !!}

    <script>
        $(document).ready(function() {
            // ===== Filter show/hide (mobile) =====
            $('#btn-filter-toggle').on('click', function () {
                var open = $('#std-filter-body').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            $('#form-select').html('');
            $('#datatable').DataTable().on('init', function() {
                $('.dt-search').remove();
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

        // Filter daftar: ubah pilihan -> muat ulang tabel (nilainya dikirim lewat ajax.data di DataTable)
        $(document).on('change', '.dt-filter', function () {
            $('#datatable').DataTable().ajax.reload();
        });
        $(document).on('click', '#filter-reset', function () {
            $('.dt-filter').val('');
            $('#datatable').DataTable().ajax.reload();
        });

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
                        url: '{{ route("edu.student-counseling-minute.destroy", ":id") }}'.replace(':id', id),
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

    @include($viewDir.'show')
    @include($viewDir.'add')
    @include($viewDir.'delete')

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
                <input type="search" id="search" class="form-control dt-filter" placeholder="Masukkan nama siswa kemudian enter">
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
                        <option value="{{ $o }}">{{ $o }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="filter-category" class="form-label text-xs">Jenis Pelanggaran</label>
                <select id="filter-category" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($categories as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label for="select" class="form-label text-xs">Jenis Pelanggaran</label>
                <select name="" id="select" class="form-control dt-filter">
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
        <!-- BEGIN: Data List -->
        {{-- {{ print_r(session('lembaga')) }} --}}
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
    </div>

</div>


@endsection