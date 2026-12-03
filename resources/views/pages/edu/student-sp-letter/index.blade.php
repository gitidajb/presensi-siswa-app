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
            $('#datatable').DataTable().on('init', function() {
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

        // Terbitkan surat. SP II & SKET (needsSpem = true): popup juga meminta hari & tanggal pemanggilan wali,
        // karena Surat Pemanggilan Wali (SPEM) ikut dicetak; nilainya dikirim sebagai spem_date (Y-m-d).
        function terbit(id, needsSpem) {
            var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            var t = new Date();
            var today = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate());

            var opts = {
                title: 'Terbitkan Surat?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Terbitkan',
                cancelButtonText: 'Batal'
            };

            if (needsSpem) {
                opts.html =
                    '<p>Nomor surat dibuat otomatis dan status berubah menjadi Diterbitkan.</p>' +
                    '<p style="margin-top:10px">Untuk SP II / SKET, <b>Surat Pemanggilan Wali (SPEM)</b> akan ikut dicetak. ' +
                    'Tentukan hari dan tanggal pemanggilan wali:</p>' +
                    '<div style="margin-top:12px;text-align:left">' +
                        '<label for="spem-date" style="display:block;font-size:13px;margin-bottom:4px">Tanggal pemanggilan</label>' +
                        '<input type="date" id="spem-date" class="swal2-input" style="margin:0;width:100%" min="' + today + '">' +
                        '<label for="spem-day" style="display:block;font-size:13px;margin:10px 0 4px">Hari</label>' +
                        '<input type="text" id="spem-day" class="swal2-input" style="margin:0;width:100%" readonly placeholder="Terisi otomatis dari tanggal">' +
                    '</div>';
                opts.didOpen = function () {
                    $('#spem-date').on('change', function () {
                        var p = String(this.value || '').split('-');
                        $('#spem-day').val(p.length === 3 ? HARI[new Date(+p[0], +p[1] - 1, +p[2]).getDay()] : '');
                    });
                };
                opts.preConfirm = function () {
                    var v = $('#spem-date').val();
                    if (!v) { Swal.showValidationMessage('Tanggal pemanggilan wali wajib diisi.'); return false; }
                    if (v < today) { Swal.showValidationMessage('Tanggal pemanggilan tidak boleh sebelum hari ini.'); return false; }
                    return v;
                };
            } else {
                opts.text = 'Nomor surat dibuat otomatis dan status berubah menjadi Diterbitkan.';
            }

            Swal.fire(opts).then((result) => {
                if (!result.isConfirmed) { return; }
                $.ajax({
                    type: 'POST',
                    url: '{{ route("edu.student-sp-letter.publish", ":id") }}'.replace(':id', id),
                    data: needsSpem ? { spem_date: result.value } : {},
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.status) {
                            $('#datatable').DataTable().ajax.reload(null, false);
                            spdRefreshIfOpen();
                            Swal.fire('Berhasil!', response.message, 'success');
                        } else {
                            Swal.fire('Gagal!', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        var j = err.responseJSON || {};
                        Swal.fire('Terjadi kesalahan!', (j.errors && j.errors.spem_date && j.errors.spem_date[0]) || j.message || 'Gagal menerbitkan surat.', 'error');
                    }
                });
            });
            return false;
        }

        // segarkan modal detail bila sedang terbuka (status & tombol ikut berubah)
        function spdRefreshIfOpen() {
            if ($('#show-confirmation-modal').hasClass('show') && typeof window.spdRefresh === 'function') { window.spdRefresh(); }
        }

        // Batalkan draf (draft -> dicabut); alasan wajib. Surat yang bukan draf tidak dapat diubah.
        function batalkan(id) {
            Swal.fire({
                title: 'Batalkan Surat?',
                text: 'Draf akan dicabut dan tidak dapat diterbitkan lagi. Bila poin siswa masih memenuhi syarat SP ini, job otomatis dapat membuat draf pengganti.',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan pembatalan',
                inputPlaceholder: 'Tulis alasan pembatalan surat',
                inputAttributes: { maxlength: 500 },
                inputValidator: function (v) {
                    if (!v || v.trim().length < 3) { return 'Alasan pembatalan wajib diisi (minimal 3 karakter).'; }
                },
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Kembali'
            }).then(function (result) {
                if (!result.isConfirmed) { return; }
                $.ajax({
                    type: 'POST',
                    url: '{{ route("edu.student-sp-letter.revoke", ":id") }}'.replace(':id', id),
                    data: { note: (result.value || '').trim() },
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.status) {
                            $('#datatable').DataTable().ajax.reload(null, false);
                            spdRefreshIfOpen();
                            Swal.fire('Berhasil!', response.message, 'success');
                        } else {
                            Swal.fire('Gagal!', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        var j = err.responseJSON || {};
                        Swal.fire('Gagal!', (j.errors && j.errors.note && j.errors.note[0]) || j.message || 'Gagal membatalkan surat.', 'error');
                    }
                });
            });
            return false;
        }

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
    {{-- @include($viewDir.'edit') --}}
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
                <label for="filter-sp" class="form-label text-xs">SP</label>
                <select id="filter-sp" class="form-control dt-filter">
                    <option value="">Semua</option>
                    @foreach ($spRules as $o)
                        <option value="{{ $o->id }}">{{ $o->code }} - {{ $o->name }}</option>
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