@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
    {{-- select2 --}}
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
            
            setTimeout(() => {
                $('.dataTable').addClass('table-striped');
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd);

                // Filter
                $('#input-filter-full_name').keydown(function(event){
                    if(event.which == 13){
                        $('#datatable').DataTable().ajax.reload();
                    }
                });

                $('#input-filter-department').change(function(){
                    $('#datatable').DataTable().ajax.reload();
                });

                $('#input-filter-status').change(function(){
                    $('#datatable').DataTable().ajax.reload();
                });
            }, 1000);
        });
    </script>


    <script>
        $(document).on('click', '.edit-icon', function() {
            let icon = $(this);
            let id = icon.data('id');
            let code = icon.data('code');
            let field = icon.data('personnel_code');
            let span = icon.closest('td').find('.editable');
            let currentText = span.text().trim();
            
            // Ubah ke input
            let input = $('<input type="text" class="form-control form-control-sm" />');
            input.val(currentText);

            // Ganti span + sembunyikan icon
            span.replaceWith(input);
            icon.hide();
            input.focus();
            input.select();

            // Tekan Enter untuk submit
            input.on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    if (code == input.val()) {
                        // Jika tidak ada perubahan, kembalikan ke teks asli
                        let span = $('<span class="editable" data-id="'+id+'" data-field="'+field+'">'+currentText+'</span>');
                        input.replaceWith(span);
                        icon.show();
                        return;
                        
                    } else {
                        updateField(id, field, input.val(), input, icon, code);
                    }
                }
            });

            // Atau keluar dari input (blur)
            input.on('blur', function() {
                if (code == input.val()) {
                    // Jika tidak ada perubahan, kembalikan ke teks asli
                    let span = $('<span class="editable" data-id="'+id+'" data-field="'+field+'">'+currentText+'</span>');
                    input.replaceWith(span);
                    icon.show();
                    return;
                } else {
                    updateField(id, field, input.val(), input, icon, code);
                }
            });
        });

        function updateField(id, field, value, inputElement, iconElement, code) {
            $.ajax({
                url: '{{ route($route) }}/'+id+'/update-code', // ganti sesuai route kamu
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    field: field,
                    value: value
                },
                success: function(response) {
                    // Kembalikan ke teks + tampilkan icon
                    let span = $('<span class="editable" data-id="'+id+'" data-field="'+field+'">'+response+'</span>');
                    inputElement.replaceWith(span);
                    iconElement.show();
                },
                error: function() {
                    swal.fire('Error', 'Gagal memperbarui data.', 'error');
                    let span = $('<span class="editable" data-id="'+id+'" data-field="'+field+'">'+code+'</span>');
                    inputElement.replaceWith(span);
                    iconElement.show();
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
                        url: '{{ route($route.".destroy", ":id") }}'.replace(':id', id),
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
