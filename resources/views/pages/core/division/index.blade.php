@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/select2/dist/css/select2.min.css') }}">
<style>
    .select2-container {
        z-index: 99999;
    }
</style>
@endsection

@section('js')
    
    {!! $dataTable->scripts() !!}
    <script src="{{ asset('library/select2/dist/js/select2.min.js') }}"></script>


    <script>
        $(document).ready(function() {
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            
            setTimeout(() => {
                $('.dataTable').addClass('table-striped');
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd);

                // Filter
                $('#input-filter-nama').keydown(function(event){
                    if(event.which == 13){
                        $('#datatable').DataTable().ajax.reload();
                    }
                });

                $('#input-filter-status').change(function(){
                    $('#datatable').DataTable().ajax.reload();
                });
            }, 1000);
        });

        function edit(id) {
            $.ajax({
                type: 'GET',
                url: '{{ route("core.division.edit", ":id") }}'.replace(':id', id),
                success: function(response) {
                    $('#input-edit-id').val(response.id);
                    $('#input-edit-school_institution_id').val(response.school_institution_id);
                    $('#input-edit-code').val(response.code);
                    $('#input-edit-name').val(response.name);
                    $('#input-edit-description').val(response.description);
                    $('#input-edit-is_active').prop('checked', response.is_active);
                    $('#edit-confirmation-modal').modal('show');


                    // -------------------------
                    // GET ONLY ROLE IDS
                    // -------------------------
                    let scheduleTypeId = [];
                    if (response.schedules_types && response.schedules_types.length > 0) {
                        scheduleTypeId = response.schedules_types.map(function(item) {
                            return String(item.schedule_type_id);
                        });
                        // SET TO SELECT2
                        $('#input-edit-schedules_types')
                            .val(scheduleTypeId)
                            .trigger('change');
                    }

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
                        url: '{{ route("core.division.destroy", ":id") }}'.replace(':id', id),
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
