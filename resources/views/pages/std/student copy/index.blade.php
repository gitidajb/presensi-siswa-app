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
            $("#failde-notification-content").removeClass("hidden");

            var addFilter = $('#form-select').html();
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            var $collapse  = $('#collapse-box').html();
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; @endunless
            $('#form-select').html('');
            $('#collapse-box').html('');

            setTimeout(() => {
                $('#datatable_wrapper .top').append($collapse);
                $('.dataTable').addClass('table-striped');
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd + addFilter);


                // Form import
                $('#form-import').submit(function(e){
                    e.preventDefault();
                    $('.err').text('');
                    $('#loading').removeClass('hide');
                    var url = $(this).attr('action');
                    $('#result-import').html('');

                    $.ajax({
                        type: 'POST',
                        data: new FormData(this),
                        processData: false,
                        contentType: false,
                        cache: false,
                        url: url,
                        success: function(response) {
                            $('#loading').addClass('hide');
                            $.each(response.data, function(key, value) {
                                let html = '';

                                if (value.import === true) {
                                    html = `
                                        <tr>
                                            <td class="whitespace-nowrap p-1">${value.full_name}</td>
                                            <td class="whitespace-nowrap p-1">${value.class_name ?? '-'}</td>
                                            <td class="whitespace-nowrap p-1">${value.student_number}</td>
                                            <td class="whitespace-nowrap p-1">${value.student_code}</td>
                                            <td class="whitespace-nowrap p-1">${value.place_of_birth}</td>
                                            <td class="whitespace-nowrap p-1">${value.date_of_birth}</td>
                                            <td class="whitespace-nowrap p-1">${value.address}</td>
                                            <td class="whitespace-nowrap p-1">${value.gender}</td>
                                            <td class="whitespace-nowrap p-1">${value.phone_number}</td>
                                            <td class="whitespace-nowrap p-1">${value.mother_name}</td>
                                            <td class="whitespace-nowrap p-1">${value.father_name}</td>
                                            <td class="whitespace-nowrap p-1 text-success">Success</td>
                                        </tr>
                                    `;
                                } else {
                                    html = `
                                        <tr class="text-danger" id="tr_index_${key}">
                                            <td class="table-p-0" id="td_full_name_${key}"><input type="text" class="form-control" name="full_name" value="${value.full_name}"></td>
                                            <td class="table-p-0" id="td_class_name_${key}"><input type="text" class="form-control" name="class_name" value="${value.class_name ?? ''}"></td>
                                            <td class="table-p-0" id="td_student_number_${key}"><input type="text" class="form-control" name="student_number" value="${value.student_number}"></td>
                                            <td class="table-p-0" id="td_student_code_${key}"><input type="text" class="form-control" name="student_code" value="${value.student_code}"></td>
                                            <td class="table-p-0" id="td_place_of_birth_${key}"><input type="text" class="form-control" name="place_of_birth" value="${value.place_of_birth}"></td>
                                            <td class="table-p-0" id="td_date_of_birth_${key}"><input type="text" class="form-control" name="date_of_birth" value="${value.date_of_birth}"></td>
                                            <td class="table-p-0" id="td_address_${key}"><input type="text" class="form-control" name="address" value="${value.address}"></td>
                                            <td class="table-p-0" id="td_gender_${key}"><input type="text" class="form-control" name="gender" value="${value.gender}"></td>
                                            <td class="table-p-0" id="td_phone_number_${key}"><input type="text" class="form-control" name="phone_number" value="${value.phone_number}"></td>
                                            <td class="table-p-0" id="td_mother_name_${key}"><input type="text" class="form-control" name="mother_name" value="${value.mother_name}"></td>
                                            <td class="table-p-0" id="td_father_name_${key}"><input type="text" class="form-control" name="father_name" value="${value.father_name}"></td>
                                            <td class="table-p-0" id="td_status_${key}">
                                                <button type="button" data-index="${key}" onclick="resend(this)" class="btn btn-sm btn-warning">Kirim Ulang</button>
                                            </td>
                                        </tr>
                                    `;
                                }

                                $('#result-import').append(html);
                                $('#result-import-siswa').removeClass('hide');
                            });
                        },
                        error: function(err){
                            $('#loading').addClass('hide');
                            $.each(err.responseJSON.errors, function(key, value) {
                                $('.err-' + key).text(value[0]);
                            });
                        },
                    });
                });
            }, 1000);
        });

        function resend(e){
            var index = $(e).data('index');
            $('.err-resend').remove();
            $(e).text('Load...');

            $.ajax({
                type: 'POST',
                url: '{{ route("std.student.resend") }}',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    index: index,
                    full_name: $('#td_full_name_' + index + ' input').val(),
                    class_name: $('#td_class_name_' + index + ' input').val(),
                    student_number: $('#td_student_number_' + index + ' input').val(),
                    student_code: $('#td_student_code_' + index + ' input').val(),
                    place_of_birth: $('#td_place_of_birth_' + index + ' input').val(),
                    date_of_birth: $('#td_date_of_birth_' + index + ' input').val(),
                    address: $('#td_address_' + index + ' input').val(),
                    gender: $('#td_gender_' + index + ' input').val(),
                    phone_number: $('#td_phone_number_' + index + ' input').val(),
                    email: $('#td_email_' + index + ' input').val(),
                    mother_name: $('#td_mother_name_' + index + ' input').val(),
                    father_name: $('#td_father_name_' + index + ' input').val(),
                },
                success: function(response) {
                    if (response.status !== false) {
                        $('#tr_index_' + response.index).removeClass('text-danger');
                        $('#td_full_name_' + response.index).text(response.full_name);
                        $('#td_class_name_' + response.index).text(response.class_name);
                        $('#td_student_number_' + response.index).text(response.student_number);
                        $('#td_student_code_' + response.index).text(response.student_code);
                        $('#td_place_of_birth_' + response.index).text(response.place_of_birth);
                        $('#td_date_of_birth_' + response.index).text(response.date_of_birth);
                        $('#td_address_' + response.index).text(response.address);
                        $('#td_gender_' + response.index).text(response.gender);
                        $('#td_phone_number_' + response.index).text(response.phone_number);
                        $('#td_mother_name_' + response.index).text(response.mother_name);
                        $('#td_father_name_' + response.index).text(response.father_name);
                        $('#td_status_' + response.index).text('Success').addClass('text-success');
                    } else {
                        $(e).text('Kirim Ulang');
                        $('.message-import').text(response.message);
                        $('.toastify-error').addClass('on').removeClass('hide');
                        setTimeout(() => {
                            $('.toastify-error').removeClass('on').addClass('hide');
                        }, 5000);
                    }
                },
                error: function(err){
                    $(e).text('Kirim Ulang');
                    $.each(err.responseJSON.errors, function(key, value) {
                        $('#td_' + key + '_' + index).append('<span class="err-resend text-danger"><br>' + value[0] + '</span>');
                    });
                },
            });
        }
        </script>







        <script>
        $(document).on('click', '.edit-icon', function() {
            let icon = $(this);
            let id = icon.data('id');
            let code = icon.data('code');
            let field = icon.data('field');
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
                        url: '{{ route("std.student.destroy", ":id") }}'.replace(':id', id),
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
        <div class="hide" id="form-select">
            <button onclick="$('#import-excel').click()" class="dt-button buttons-html5 btn btn-rounded btn-custom-warning-soft mr-2">
                <i class="fa fa-file-excel mr-2"></i>
                Import Excel 
            </button>
        </div>

        <div style="display: none" id="collapse-box">
            <div class="accordion-item">
                <div id="faq-accordion-content-2" class="accordion-header" style="display: none">
                    <button class="accordion-button collapsed" id="import-excel" type="button" data-tw-toggle="collapse" data-tw-target="#faq-accordion-collapse-2" aria-expanded="false" aria-controls="faq-accordion-collapse-2"></button>
                </div>
                <div id="faq-accordion-collapse-2" class="accordion-collapse collapse" aria-labelledby="faq-accordion-content-2" style="display: none" data-tw-parent="#faq-accordion-1">
                    <div class="border border-slate-200/60 dark:border-darkmode-400 rounded-md p-5">
                        <form action="{{ route('std.student.import') }}" method="post" enctype="multipart/form-data" id="form-import">
                            @csrf
                            <div class="grid grid-cols-12 gap-x-6">

                                <div class="intro-y col-span-12 lg:col-span-12">
                                    <div class="mt-3">
                                        <h2 class="text-warning font-medium text-2xl">Catatan : </h2>
                                        <p class="text-slate-500 dark:text-slate-400 text-lg ">
                                            Silahkan klik <b><i>download template excel</i></b> terlebih dahulu dan isi data sesuai dengan format yang telah disediakan,
                                            <br>
                                            Pastikan data referensi seperti <b><i>"Nama Kelas"</i></b> sama persis dengan nama yang ada didaftar <b><i>Menu Kelas</i></b>. 
                                            <br>
                                            Huruf besar, huruf kecil, spasi, tanda baca, dll dipastikan sudah benar dan sama persis dengan nama yang ada didaftar <b><i>Menu Kelas</i></b>.
                                            <br>
                                            Untuk meninimalkan kesalahan, silahkan copy paste <b><i>"Nama Kelas"</i></b> yang ada didaftar <b><i>Menu Kelas</i></b>.
                                        </p>

                                        <div class="mt-5 hide" id="result-import-siswa">
                                            <h2 class="text-warning font-medium text-2xl"> Hasil Import Siswa  </h2>
                                            <div class="table-responsive"> 
                                                <table class="table table-sm">
                                                    <thead>
                                                        <tr>
                                                            <th class="whitespace-nowrap"> Nama </th>
                                                            <th class="whitespace-nowrap"> KELAS </th>
                                                            <th class="whitespace-nowrap"> NIS </th>
                                                            <th class="whitespace-nowrap"> KODE SISWA </th>
                                                            <th class="whitespace-nowrap"> TEMPAT LAHIR </th>
                                                            <th class="whitespace-nowrap"> TANGGAL LAHIR </th>
                                                            <th class="whitespace-nowrap"> ALAMAT </th>
                                                            <th class="whitespace-nowrap"> JENIS KELAMIN </th>
                                                            <th class="whitespace-nowrap"> NO HP </th>
                                                            <th class="whitespace-nowrap"> EMAIL </th>
                                                            <th class="whitespace-nowrap"> IBU </th>
                                                            <th class="whitespace-nowrap"> BAPAK </th>
                                                            <th class="whitespace-nowrap"> STATUS </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="result-import"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="intro-y col-span-12 lg:col-span-3" style="align-content:end">
                                    <a href="{{ url('import-excel/template-excel-import-siswa.xlsx') }}" class="btn btn-success-soft btn-lg w-full" target="_blank"> <i class="fa fa-download mr-2"></i> Download Template Excel</a>

                                </div>
                                <div class="intro-y col-span-12 lg:col-span-3" style="align-content:end">
                                    <button type="button" onclick="$('#result-import').html('');$('#result-import-siswa').addClass('hide');$('#file-excel').val();$('#import-excel').click();" class="btn btn-lg  btn-secondary w-full"> <i class="fa fa-times mr-2"></i> Tutup </button>
                                </div>
                                <div class="intro-y col-span-6 lg:col-span-3" style="align-content:end">
                                    <button type="button" onclick="$('#datatable').DataTable().ajax.reload();$('#result-import').html('');$('#result-import-siswa').addClass('hide');$('#file-excel').val();$('#import-excel').click();" class="btn btn-lg  btn-pending w-full"> 
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide mr-3 lucide-refresh-cw"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                                        Tutup & Reload Data 
                                    </button>
                                </div>

                                <div class="intro-y col-span-6 lg:col-span-3">
                                    <div class="mt-3">
                                        <input type="file" class="form-control" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" name="file" id="file-excel">
                                        <div class="form-help"> Tipe file : .xlsx</div>
                                        <div class="form-help text-danger err err-file"></div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-lg  btn-custom-warning w-full" id="btn_terapkan"> <i class="fa fa-upload mr-2"></i> Import Excel</button>
                                    </div>
                                </div>

                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
        <!-- BEGIN: Data List -->


        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            {{ $dataTable->table() }}
        </div>
        <!-- END: Data List -->
    </div>

</div>


@endsection