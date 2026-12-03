@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/select2/dist/css/select2.min.css') }}">
<style>
    /* select2 pada bar filter: tinggi mengikuti form-control */
    #std-filter-body .select2-container { width: 100% !important; }
    /* .select2-container { z-index: 99999; } */
    .select2-container .select2-selection--multiple { min-height: 38px; border-color: #e2e8f0; border-radius: 6px; }
    .select2-container--default .select2-selection--multiple .select2-selection__choice { margin-top: 5px; }
    .select2-container .select2-selection--single { height: 38px; border-color: #e2e8f0; border-radius: 6px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }

    /* ===== Filter collapsible (mobile): default tersembunyi, tombol Filter untuk show/hide ===== */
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
    <script src="{{ asset('library/select2/dist/js/select2.min.js') }}"></script>

    {!! $dataTable->scripts() !!}

    <script>
        // Filter aktif daftar siswa. Dipakai modal detail (show.blade.php) agar total pelanggaran/prestasi,
        // catatan dan history point mengikuti filter yang sedang dipilih.
        window.studentListFilters = function () {
            return {
                keyword: $.trim($('#input-filter-keyword').val() || ''),
                academic_year_id: $('#input-filter-academic_year_id').val() || [],
                semester_id: $('#input-filter-semester_id').val() || [],
                class_id: $('#input-filter-class_id').val() || [],
                student_status: $('#input-filter-status').val() || []
            };
        };

        // Teks filter tahun akademik & semester yang aktif (keterangan di modal detail; hanya memfilter poin)
        window.studentListFilterText = function () {
            var out = [];
            [['#input-filter-academic_year_id', 'Tahun Akademik'], ['#input-filter-semester_id', 'Semester']].forEach(function (f) {
                var names = $(f[0]).find('option:selected').map(function () { return $.trim($(this).text()); }).get();
                if (names.length) { out.push(f[1] + ' ' + names.join(', ')); }
            });
            return out;
        };

        $(document).ready(function () {
            // ===== Filter show/hide (mobile) =====
            $('#btn-filter-toggle').on('click', function () {
                var open = $('#std-filter-body').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            // ===== select2: tahun akademik, semester, kelas, status =====
            $('.std-select2').each(function () {
                $(this).select2({
                    width: '100%',
                    placeholder: 'Semua',
                    closeOnSelect: false,
                    minimumResultsForSearch: $(this).data('search') === false ? Infinity : 0
                });
            });

            var $table = function () { return $('#datatable').DataTable(); };

            $('#input-filter-academic_year_id, #input-filter-semester_id, #input-filter-class_id, #input-filter-status').on('change', function () {
                $table().draw();
            });

            // cari siswa: otomatis setelah berhenti mengetik, atau langsung dengan Enter
            var $keyword = $('#input-filter-keyword'), keywordTimer = null, lastKeyword = '';
            function searchKeyword() {
                var v = $.trim($keyword.val());
                if (v === lastKeyword) return;
                lastKeyword = v;
                $table().search(v).draw();
            }
            $keyword.on('input', function () {
                clearTimeout(keywordTimer);
                keywordTimer = setTimeout(searchKeyword, 400);
            }).on('keydown', function (e) {
                if (e.which === 13) { clearTimeout(keywordTimer); searchKeyword(); }
            });

            // jumlah baris per halaman
            $('#input-filter-length').on('change', function () {
                $table().page.len($(this).val()).draw();
            });
            // sinkronkan bila jumlah baris diubah dari tempat lain (mis. filter baris di header tabel)
            $('#datatable').on('length.dt', function (e, settings, len) {
                $('#input-filter-length').val(len);
                $('.filter-pagination').val(len);
            });

            // reset semua filter
            $('#btn-filter-reset').on('click', function () {
                clearTimeout(keywordTimer);
                $keyword.val(''); lastKeyword = '';
                $('.std-select2').val(null).trigger('change.select2');
                $table().draw();
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            $("#failde-notification-content").removeClass("hidden");

            var addFilter = $('#form-select').html();
            var btnAdd = '<button data-tw-toggle="modal" onclick="add()" data-tw-target="#add-confirmation-modal" class="btn btn-add btn-rounded btn-custom-warning shadow-md mt-2 mr-2"> <i class="fa fa-plus mr-2"></i> Add {{ $title }} </button>';
            var $collapse  = $('#collapse-box').html();
            var btnImport = '<a href="{{ route('std.student.import-excel.create') }}" class="btn btn-rounded btn-custom-warning-soft shadow-md mt-2 mr-2"> <i class="fa fa-file-excel mr-2"></i> Import Excel </a>';
            @unless (\App\Support\Rbac::can('create')) btnAdd = ''; btnImport = ''; @endunless
            $('#form-select').html('');
            $('#collapse-box').html('');

            setTimeout(() => {
                $('#datatable_wrapper .top').append($collapse);
                $('.dataTable').addClass('table-striped');
                $('.dt-search').remove();
                $('.dt-buttons').prepend(btnAdd + btnImport + addFilter);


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
        // Edit kode kartu inline: Enter / klik di luar = simpan, Esc = batal
        $(document).on('click', '.edit-icon', function() {
            var icon = $(this);
            var id = icon.attr('data-id');
            var field = icon.attr('data-field');
            var code = icon.attr('data-code') || '';          // nilai tersimpan saat ini
            var span = icon.closest('td').find('.editable');
            var busy = false;                                  // cegah kirim ganda (Enter lalu blur)

            var input = $('<input type="text" class="form-control form-control-sm" maxlength="255" />').val(code);
            span.replaceWith(input);
            icon.hide();
            input.trigger('focus').trigger('select');

            function restore(value) {
                var text = $('<span class="editable"></span>').attr({ 'data-id': id, 'data-field': field, 'data-code': value }).text(value);
                input.replaceWith(text);
                icon.attr('data-code', value).show();
            }
            function submit() {
                if (busy) return;
                var value = $.trim(input.val());
                if (value === code) { busy = true; restore(code); return; }   // tidak ada perubahan
                busy = true;
                input.prop('disabled', true);
                updateCode(id, field, value).done(function(res) {
                    restore((res.data && res.data.code) || value);
                }).fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memperbarui kode.';
                    Swal.fire('Gagal', msg, 'error');
                    restore(code);                              // kembalikan nilai lama
                });
            }

            input.on('keydown', function(e) {
                if (e.which === 13) { e.preventDefault(); submit(); }
                else if (e.which === 27) { busy = true; restore(code); }
            }).on('blur', submit);
        });

        function updateCode(id, field, value) {
            return $.ajax({
                url: '{{ route("std.student.update-code", ":id") }}'.replace(':id', id),
                type: 'POST',
                dataType: 'json',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                data: { id: id, field: field, value: value }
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

    <!-- BEGIN: Filter -->
    <div class="box p-5 mt-5">
        <!-- Tombol show/hide filter: hanya tampil di mobile -->
        <button type="button" id="btn-filter-toggle" class="btn btn-outline-secondary std-filter-toggle" aria-expanded="false" aria-controls="std-filter-body">
            <span><i class="fa fa-filter mr-2"></i> Filter</span>
            <i class="fa fa-chevron-down std-filter-chevron"></i>
        </button>
        <div id="std-filter-body" class="std-filter-body grid grid-cols-12 gap-3">
            <div class="col-span-12 lg:col-span-6">
                <label class="form-label" for="input-filter-keyword">Cari Siswa</label>
                <input type="search" id="input-filter-keyword" class="form-control" placeholder="Nama / NIK / NISN / NIPD / Kode kartu (RFID)" autocomplete="off">
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-academic_year_id">Tahun Akademik</label>
                <select id="input-filter-academic_year_id" class="form-control">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($year->status == 'Active') >{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-semester_id">Semester</label>
                <select id="input-filter-semester_id" class="form-control std-select2" multiple data-search="false">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($semester->status == 'Active')>{{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-class_id">Kelas</label>
                <select id="input-filter-class_id" class="form-control std-select2" multiple>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-status">Status</label>
                <select id="input-filter-status" class="form-control std-select2" multiple data-search="false">
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}">{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <label class="form-label" for="input-filter-length">Baris</label>
                <select id="input-filter-length" class="form-control">
                    <option value="10">10 Baris</option>
                    <option value="25">25 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="250">250 Baris</option>
                    <option value="500">500 Baris</option>
                </select>
            </div>
            <div class="col-span-12 sm:col-span-6 lg:col-span-3 flex items-end">
                <button type="button" id="btn-filter-reset" class="btn btn-secondary w-full">Reset</button>
            </div>
        </div>
    </div>
    <!-- END: Filter -->

    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="hide" id="form-select">
            {{-- <button onclick="$('#import-excel').click()" class="dt-button buttons-html5 btn btn-rounded btn-custom-warning-soft mr-2">
                <i class="fa fa-file-excel mr-2"></i>
                Import Excel 
            </button> --}}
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