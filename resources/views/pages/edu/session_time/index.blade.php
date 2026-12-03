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
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            
            setTimeout(() => {
                $('.dataTable').addClass('table-striped');
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd);

                // Filter
                $('#input-filter-periode').keydown(function(event){
                    if(event.which == 13){
                        $('#datatable').DataTable().ajax.reload();
                    }
                });
            }, 1000);
        });

        function formatTimeToHHMM(timeString) {
            if (!timeString) return '';
            return timeString.slice(0, 5); // ambil HH:MM
        }


        function edit(id) {
            $.ajax({
                type: 'GET',
                url: '{{ route("edu.session-time.edit", ":id") }}'.replace(':id', id),
                success: function(response) {
                    $('#input-edit-id').val(response.id);
                    $('#input-edit-time_period').val(response.time_period);
                    $('#input-edit-start_time').val(formatTimeToHHMM(response.start_time));
                    $('#input-edit-end_time').val(formatTimeToHHMM(response.end_time));
                    $('#input-edit-description').val(response.description);
                    $('#edit-confirmation-modal').modal('show');
                }
            });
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
                        url: '{{ route("edu.session-time.destroy", ":id") }}'.replace(':id', id),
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

    @include($viewDir.'add')
    @include($viewDir.'edit')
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
        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
    </div>
</div>

@endsection
