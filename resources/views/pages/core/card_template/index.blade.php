@extends('layouts.app')

@section('title')
    {{ $title ?? 'Manajemen Desain Kartu' }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
@endsection

@section('js')
    <script src="{{ asset('library/bootstrap/dist/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('library/selectric/public/jquery.selectric.min.js') }}"></script>
    <script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>

    {!! $dataTable->scripts() !!}

    <script>
        function setActive(id, confirm=true) {
            if (!confirm) {
                var title = 'Nonaktifkan Template';
                var text = 'Apakah Anda yakin ingin menonaktifkan template ini?';
                var icon = 'warning';
                var confirmButtonText = 'Ya, nonaktifkan!';
                var fireMessage = 'Template berhasil dinonaktifkan.'; 
            } else {
                var title = 'Aktifkan Template';
                var text = 'Apakah Anda yakin ingin mengaktifkan template ini?';
                var icon = 'warning';
                var confirmButtonText = 'Ya, aktifkan!';
                var fireMessage = 'Template berhasil diaktifkan.';
            }
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: confirmButtonText,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route("core.card-template.set-active", ":id") }}'.replace(':id', id),
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            Swal.fire('Berhasil!', fireMessage, 'success');
                            $('#datatable').DataTable().draw();
                        },
                        error: function(xhr) {
                            const error = xhr.responseJSON?.message || 'Gagal mengaktifkan template';
                            Swal.fire('Error!', error, 'error');
                        }
                    });
                }
            });
        }

        function deleteTemplate(id) {
            Swal.fire({
                title: 'Hapus Template',
                text: 'Apakah Anda yakin ingin menghapus template ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route("core.card-template.destroy", ":id") }}'.replace(':id', id),
                        type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            Swal.fire('Berhasil!', 'Template berhasil dihapus.', 'success');
                            $('#datatable').DataTable().draw();
                        },
                        error: function(xhr) {
                            const error = xhr.responseJSON?.message || 'Gagal menghapus template';
                            Swal.fire('Error!', error, 'error');
                        }
                    });
                }
            });
        }

        $(document).ready(function() {
            var select = $('#form-select').html();
            var btnAdd = '<button data-tw-toggle="modal" onclick="resetForm()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Tambah Template </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#form-select').html('');
            setTimeout(() => {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd + select + '<input type="search" id="search" class="form-control form-control-rounded w-56 pr-3 mt-2 mr-2" placeholder="Cari template...">');
                $("#search").keypress(function(e) {
                    if (e.which === 13) {
                        var val = $(this).val();
                        $('#cardtemplates-table').DataTable().search(val).draw();
                    }
                });
                $('#select').change(function() {
                    $('#cardtemplates-table').DataTable().page.len($(this).val()).draw();
                });
            }, 1000);
        });

        function resetForm() {
            $('#templateForm')[0].reset();
            $('#templateForm').attr('action', '{{ route("core.card-template.store") }}');
            $('#templateForm').attr('method', 'POST');
            $('#form-title').text('Tambah Template Baru');
        }
    </script>

    @include('pages.core.card_template.add')
    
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
        <div id="form-select">
            <select name="" id="select" class="form-control form-control-rounded w-32 pr-3 mt-2 mr-2">
                <option value="10">10 Baris</option>
                <option value="25">25 Baris</option>
                <option value="50">50 Baris</option>
                <option value="100">100 Baris</option>
            </select>
        </div>
        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
    </div>
</div>
@endsection
