@extends('layouts.app')

@section('title')
    {{ ucfirst(segments()) }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">

{{-- <link href="https://cdn.datatables.net/v/dt/jszip-3.10.1/dt-2.1.3/b-3.1.1/b-colvis-3.1.1/b-html5-3.1.1/b-print-3.1.1/datatables.min.css" rel="stylesheet"> --}}
{{-- 
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/dataTables.bootstrap5.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/responsive.bootstrap5.min.css')}}"> 
<link rel="stylesheet" type="text/css" href="{{asset('library/tables/css/buttons.bootstrap5.min.css')}}">
--}}
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">

<style>
    .table-overflow-x{ border-top: solid 1px #e5e7eb; overflow-x: auto; }
    .hide{display: none}
    .dt-paging-button {
        display: inline-flex;
        cursor: pointer;
        align-items: center;
        margin: 0 5px;
        border-radius: 9999px;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-width: 1px;
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
        font-weight: 500;
        --tw-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --tw-shadow-colored: 0 1px 2px 0 var(--tw-shadow-color);
        box-shadow: var(--tw-ring-offset-shadow, 0 0 #0000), var(--tw-ring-shadow, 0 0 #0000), var(--tw-shadow);
        transition-property: color, background-color, border-color, fill, stroke, opacity, box-shadow, transform, filter, -webkit-text-decoration-color, -webkit-backdrop-filter;
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter, -webkit-text-decoration-color, -webkit-backdrop-filter;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        transition-duration: 200ms;
    }
    .ellipsis{
        letter-spacing: 5px; 
        font-size: 25px;
    }
    .dt-paging-button.current{
        --tw-border-opacity: 1;
        border-color: rgb(var(--color-orange) / var(--tw-border-opacity));
        --tw-bg-opacity: 1;
        background-color: rgb(var(--color-orange) / var(--tw-bg-opacity));
        --tw-text-opacity: 1;
        color: rgb(var(--color-slate-900) / var(--tw-text-opacity));
    }
    .dt-paging-button.disabled{
            border-color: rgb(var(--color-dark) / var(--tw-border-opacity));
        --tw-border-opacity: 0.05;
        background-color: rgb(var(--color-dark) / var(--tw-bg-opacity));
        --tw-bg-opacity: 0.2;
        --tw-text-opacity: 1;
        color: rgb(var(--color-dark) / var(--tw-text-opacity));
        cursor: not-allowed;
    }
    .dt-buttons, .dt-paging{
        margin: 20px 0;
    } 

    .icons-menu,
    .icons-menu a{
        display: inline !important
    }
    .dropdown-contents{
        margin-top: 0 !important;
        padding: 0 1rem !important;
        box-shadow: none !important;
    }
    .dropdown-contents li a{
        padding: 0.5rem !important;
    }
    .dropdown-contents li a:hover{
        color: rgb(var(--color-blue) / 1);
    }
    .dropdown-contents li .cursor-disable:hover{
        color: gray;
    }
    .cursor-disable{
        cursor: not-allowed
    }
</style>
@endsection

@section('js')
    <script src="{{ asset('library/bootstrap/dist/js/bootstrap.min.js') }}"></script>

    <script src="{{ asset('library/selectric/public/jquery.selectric.min.js') }}"></script>
    <script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>

 
    {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/v/dt/jszip-3.10.1/dt-2.1.3/b-3.1.1/b-colvis-3.1.1/b-html5-3.1.1/b-print-3.1.1/datatables.min.js"></script> --}}

    <script>
        function formatChildren(children, level) {
            var html = '';
            // Make sure 'children' is an array before looping through it
            if (Array.isArray(children)) {
                children.forEach(function(child) {

                    if (child.children.length > 0) {
                        var $delete = '<button class="btn cursor-disable btn-rounded w-6 h-6 btn-secondary-soft btn-sm mr-2"><i class="fa fa-times"></i></button>';
                    } else {
                        var $delete = '<button class="btn btn-rounded w-6 h-6 btn-danger-soft btn-sm" onclick="return hapus(' + child.id + ');"><i class="fa fa-trash"></i></button>';
                    }

                    @unless (\App\Support\Rbac::can('delete')) $delete = ''; @endunless

                    
                    var in_active = '';
                    if (!child.is_active) {
                        var in_active = 'bg-slate-200';
                    }

                    var btnAddMenu = '<button data-tw-toggle="modal" data-tw-target="#add-confirmation-modal" onclick="return add(`+child.id+`, `+child.parent_id+`)" class="btn btn-rounded w-6 h-6 btn-sucess-soft btn-sm mr-2"><i class="fa fa-plus"></i></button>';
                    var btnEditMenu = '<button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(`+child.id+`, `+child.parent_id+`)" class="btn btn-rounded w-6 h-6 btn-primary-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>';
                    @unless (\App\Support\Rbac::can('create')) btnAddMenu = ''; @endunless
                    @unless (\App\Support\Rbac::can('update')) btnEditMenu   = ''; @endunless

                    html += `
                    <tr class="">
                        <td class="`+in_active+`">
                            <div class="flex items-center" style="padding-left: ` + (level * 30) + `px;">
                                <div class="flex justify-center items-center">
                                    `+btnAddMenu+`
                                    `+btnEditMenu+`
                                    `+$delete+`
                                </div>
                                <div class="ml-6 mr-3">`+child.icons+`</div>
                                `+child.name+`
                            </div>
                        </td>
                    </tr>
                    `;

                    if (child.children.length > 0) {
                        html += formatChildren(child.children, level + 1);  // Increment level for nested children
                    }
                });
            }
            return html;  // Return formatted HTML for child rows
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
                        url: '{{ route("menu.destroy", ":id") }}'.replace(':id', id),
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
    {!! $dataTable->scripts() !!}

    <script>
        $(document).ready(function() {
            var btnAdd = '<button data-tw-toggle="modal" onclick="add(``,``)" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ ucfirst(segments()) }} </button>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            
            setTimeout(() => {
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd)
            }, 1000);
        })



        

    </script>
@include('pages.portal.'.request()->route()->getName().'.add')
@include('pages.portal.'.request()->route()->getName().'.edit')
@include('pages.portal.'.request()->route()->getName().'.delete')
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                Daftar {{ ucfirst(segments()) }}
            </h2>
        </div>
    </div>
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
            <div class="text-slate-500"> Catatan : Menu yg di non aktifkan tidak akan muncul di menu bar web sekolah, namun tetap bisa membuat berita berdasarkan kategori menu yg tidak aktif </div>
        </div>
        <!-- END: Data List -->
    </div>

</div>


@endsection