@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('js')
    {!! $dataTable->scripts() !!}

    <script>
        $(document).ready(function () {
            var btnAdd = '<a href="{{ route("core.special-schedules.edit") }}" class="btn btn-primary mt-2 mr-2"><i class="fa fa-plus mr-2"></i> Tambah Jadwal Khusus</a>';
            $('#datatable').DataTable().on('init', function () {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd + '<input type="search" id="search" class="form-control form-control-rounded w-56 pr-3 mt-2 mr-2" placeholder="Search then press enter">');
                $('#search').keypress(function (e) {
                    if (e.which === 13) {
                        $('#datatable').DataTable().search($(this).val()).draw();
                    }
                });
            });
        });

        function hapus(id) {
            Swal.fire({
                title: 'Hapus jadwal khusus?',
                text: 'Setelah dihapus, rombel kembali memakai jadwal reguler. Absensi yang sudah tercatat tidak berubah.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (!result.isConfirmed) { return; }
                $.ajax({
                    type: 'DELETE',
                    url: '{{ route("core.special-schedules.remove", ":id") }}'.replace(':id', id),
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function (response) {
                        if (response.status) {
                            Swal.fire('Terhapus!', response.message, 'success');
                            $('#datatable').DataTable().ajax.reload();
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    },
                    error: function (err) {
                        Swal.fire('Terjadi kesalahan!', (err.responseJSON || {}).message || '', 'error');
                    }
                });
            });
            return false;
        }
    </script>
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">Daftar {{ $title }}</h2>
            <div class="mt-3">
                @include('pages.core.attendance_schedules.partials.tabs', ['active' => 'special'])
            </div>
            <div class="mt-3 text-slate-500 text-sm">
                Pada tanggal jadwal khusus aktif, rombel yang terdaftar memakai jam slot-nya (bukan Jadwal Presensi).
                Rombel yang tidak terdaftar tetap memakai Jadwal Presensi.
            </div>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
    </div>
</div>
@endsection
