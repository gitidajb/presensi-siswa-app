@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('js')
<script>
$(function () {
    var $form = $('#form-print');
    var $btn = $('#btn-print');
    var btnLabel = $btn.text();
    var studentsXhr = null;
    var ESC = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};

    $.ajaxSetup({headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}});

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ESC[c]; });
    }

    function emptyRow(text) {
        return '<tr><td colspan="5">' + esc(text) + '</td></tr>';
    }

    var MAX = {{ (int) $maxStudents }};

    function syncSelectAll() {
        var total = $('input[name="student_ids[]"]').length;
        var checked = $('input[name="student_ids[]"]:checked').length;
        $('#select-all-students').prop('checked', total > 0 && checked === Math.min(total, MAX));
    }

    // Select all: hanya MAX siswa pertama yang terpilih
    $('#select-all-students').on('change', function () {
        var $boxes = $('input[name="student_ids[]"]');
        $boxes.prop('checked', false);
        if (this.checked) {
            $boxes.slice(0, MAX).prop('checked', true);
            if ($boxes.length > MAX) {
                showToast('Maksimal ' + MAX + ' siswa per cetak. ' + MAX + ' siswa pertama dipilih.', 'error');
            }
        }
        syncSelectAll();
    });

    $(document).on('change', 'input[name="student_ids[]"]', function () {
        if ($('input[name="student_ids[]"]:checked').length > MAX) {
            $(this).prop('checked', false);
            showToast('Maksimal ' + MAX + ' siswa per cetak', 'error');
        }
        syncSelectAll();
    });

    // Jenis kertas hanya relevan untuk PDF (PNG/JPG memakai ukuran kartu)
    $('#source_file_type_id').on('change', function () {
        $('#source_paper_type_id').prop('disabled', $(this).val() !== 'pdf');
    }).trigger('change');

    // Tampilkan siswa berdasarkan kelas
    $('#source_class_id').on('change', function () {
        var classId = $(this).val();
        $('#select-all-students').prop('checked', false);

        if (studentsXhr) { studentsXhr.abort(); } // abaikan respons kelas sebelumnya

        if (!classId) {
            $('#students-table tbody').html(emptyRow('Silakan pilih kelas untuk menampilkan siswa'));
            return;
        }

        $('#students-table tbody').html(emptyRow('Loading...'));

        studentsXhr = $.post('{{ route("std.student.card.students") }}', {class_id: classId})
            .done(function (res) {
                if (!res.status) {
                    showToast(res.message || 'Gagal mengambil data', 'error');
                    $('#students-table tbody').html(emptyRow('Gagal mengambil data'));
                    return;
                }
                var html = '';
                $.each(res.data, function (i, s) {
                    var cls = (s.class_room_latest && s.class_room_latest.class) ? s.class_room_latest.class.name : '';
                    html += '<tr>' +
                        '<td><input type="checkbox" name="student_ids[]" value="' + esc(s.id) + '"></td>' +
                        '<td>' + esc(s.student_number || s.nisn) + '</td>' +
                        '<td>' + esc(s.name) + '</td>' +
                        '<td>' + esc(cls) + '</td>' +
                        '<td>' + esc(s.status) + '</td>' +
                        '</tr>';
                });
                $('#students-table tbody').html(html || emptyRow('Tidak ada siswa'));
            })
            .fail(function (xhr, status) {
                if (status === 'abort') { return; }
                showToast('Terjadi kesalahan saat mengambil data', 'error');
                $('#students-table tbody').html(emptyRow('Gagal mengambil data'));
            });
    });

    // Cetak via AJAX: error tampil sebagai toast, halaman tidak ditinggalkan
    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$('#source_template_id').val()) {
            return showToast('Pilih jenis kartu terlebih dahulu', 'error');
        }
        var selected = $('input[name="student_ids[]"]:checked').length;
        if (!selected) {
            return showToast('Pilih minimal satu siswa', 'error');
        }
        if (selected > MAX) {
            return showToast('Maksimal ' + MAX + ' siswa per cetak', 'error');
        }

        setLoading(true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.status && res.data && res.data.path) {
                downloadFile(res.data.path, res.data.file);
                showToast('Kartu berhasil dibuat', 'success');
            } else {
                showToast(res.message || 'Gagal membuat kartu', 'error');
            }
        }).fail(function (xhr) {
            var body = xhr.responseJSON || {};
            var msg = body.message || 'Terjadi kesalahan saat mencetak kartu siswa';
            if (xhr.status === 422 && body.errors) {
                msg = Object.values(body.errors)[0][0];
            }
            showToast(msg, 'error');
        }).always(function () {
            setLoading(false);
        });
    });

    function setLoading(on) {
        $btn.prop('disabled', on).text(on ? 'Memproses... (mohon tunggu)' : btnLabel);
    }

    function downloadFile(url, name) {
        var a = document.createElement('a');
        a.href = url;
        a.download = name || '';
        a.target = '_blank';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
});

// Helper Toastify (pesan di-set lewat .text() agar aman dari injeksi HTML)
function showToast(message, type) {
    var isSuccess = type === 'success';
    var $toast = $(
        '<div class="toastify ' + (isSuccess ? 'toastify-success' : 'toastify-error') + ' toastify-right on toastify-top" style="transform: translate(0px, 0px); top: 15px;">' +
            '<div class="toastify-content flex"><div class="ml-4 mr-4">' +
                '<div class="font-medium ' + (isSuccess ? 'text-success' : 'text-danger') + ' toast-title"></div>' +
                '<div class="text-slate-500 mt-1 toast-message"></div>' +
            '</div></div>' +
            '<span class="toast-close">✖</span>' +
        '</div>'
    );
    $toast.find('.toast-title').text(isSuccess ? 'Sukses!' : 'Error!');
    $toast.find('.toast-message').text(message);

    function close() {
        $toast.removeClass('on').addClass('hide');
        setTimeout(function () { $toast.remove(); }, 300);
    }
    $toast.find('.toast-close').on('click', close);
    $('body').append($toast);
    setTimeout(close, 4000);
}
</script>
@endsection

@section('content')
<div class="content">
    <form id="form-print" method="POST" action="{{ route('std.student.card.print') }}">
        @csrf
        <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
                <h2 class="intro-y text-lg font-medium mt-5">{{ $title }}</h2>
            </div>
        </div>

        <div class="grid box p-5 pt-5 grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 lg:col-span-3">
                <label class="form-label">Pilih Kelas</label>
                <select id="source_class_id" name="class_id" class="form-control">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($kelas as $k)
                        <option value="{{ $k->id }}">{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="intro-y col-span-12 lg:col-span-3">
                <label class="form-label">Pilih Jenis Kartu</label>
                <select id="source_template_id" name="template_id" class="form-control">
                    <option value="">-- Pilih Jenis Kartu --</option>
                    @foreach($templates as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="intro-y col-span-12 lg:col-span-3">
                <label class="form-label">Pilih Jenis File</label>
                <select id="source_file_type_id" name="file_type" class="form-control">
                    @foreach($fileTypes as $k => $o)
                        <option value="{{ $k }}" {{ $k == 'pdf' ? 'selected' : '' }}>{{ $o }}</option>
                    @endforeach
                </select>
            </div>

            <div class="intro-y col-span-12 lg:col-span-3">
                <label class="form-label">Pilih Jenis Kertas</label>
                <select id="source_paper_type_id" name="paper_type" class="form-control">
                    @foreach($paperTypes as $k => $p)
                        <option value="{{ $k }}" {{ $k == 'A4' ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <div class="intro-y col-span-12 mt-4">
                <div class="table-responsive">
                    <table class="table table-sm" id="students-table">
                        <thead>
                            <tr>
                                <th class="w-10">
                                    <label class="checkbox">
                                        <input type="checkbox" id="select-all-students">
                                        <span class="checkbox-title">Pilih Semua</span>
                                    </label>
                                </th>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5">Silakan pilih kelas untuk menampilkan siswa</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button id="btn-print" type="submit" class="btn btn-success text-white">Cetak Kartu</button>
                    <span class="text-slate-500 ml-3">Maksimal {{ $maxStudents }} siswa per cetak.</span>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection