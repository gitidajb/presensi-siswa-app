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
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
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

        function terbit(id) {
            Swal.fire({
                title: 'Terbitkan Surat?',
                text: 'Nomor surat dibuat otomatis dan status berubah menjadi Diterbitkan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Terbitkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) { return; }
                $.ajax({
                    type: 'POST',
                    url: '{{ route("edu.student-sp-letter.publish", ":id") }}'.replace(':id', id),
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.status) {
                            $('#datatable').DataTable().ajax.reload(null, false);
                            // jika modal detail sedang terbuka, segarkan isinya (nomor & status baru)
                            if (typeof spdRefresh === 'function' && $('#show-confirmation-modal').hasClass('show')) { spdRefresh(); }
                            Swal.fire('Berhasil!', response.message, 'success');
                        } else {
                            Swal.fire('Gagal!', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        Swal.fire('Terjadi kesalahan!', (err.responseJSON || {}).message || 'Gagal menerbitkan surat.', 'error');
                    }
                });
            });
            return false;
        }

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
                        url: '{{ route("edu.student-sp-letter.destroy", ":id") }}'.replace(':id', id),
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
    @include($viewDir.'edit')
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