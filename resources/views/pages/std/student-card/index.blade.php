@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('js')
@php $captureVer = @filemtime(public_path('js/student-card-capture.js')) ?: 1; @endphp
<script src="{{ asset('js/student-card-capture.js') }}?v={{ $captureVer }}"></script>
<script>
$(function () {
    var $tbody = $('#students-table tbody');
    var studentsXhr = null;
    var busy = false;
    var ESC = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};

    $.ajaxSetup({headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}});

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ESC[c]; });
    }

    function emptyRow(text) {
        return '<tr><td colspan="6">' + esc(text) + '</td></tr>';
    }

    // 1) Pilih kelas -> daftar siswa langsung tampil
    $('#source_class_id').on('change', function () {
        var classId = $(this).val();
        $('#search-student').val('');

        if (studentsXhr) { studentsXhr.abort(); } // abaikan respons kelas sebelumnya

        if (!classId) {
            $tbody.html(emptyRow('Silakan pilih kelas untuk menampilkan siswa'));
            return;
        }

        $tbody.html(emptyRow('Loading...'));

        studentsXhr = $.post('{{ route("std.student.card.students") }}', {class_id: classId})
            .done(function (res) {
                if (!res.status) {
                    showToast(res.message || 'Gagal mengambil data', 'error');
                    $tbody.html(emptyRow('Gagal mengambil data'));
                    return;
                }
                var html = '';
                $.each(res.data, function (i, s) {
                    var cls = (s.class_room_latest && s.class_room_latest.class) ? s.class_room_latest.class.name : '';
                    html += '<tr class="student-row">' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td>' + esc(s.student_number || s.nisn) + '</td>' +
                        '<td>' + esc(s.name) + '</td>' +
                        '<td>' + esc(cls) + '</td>' +
                        '<td>' + esc(s.status) + '</td>' +
                        '<td><button type="button" class="btn btn-success btn-sm text-white btn-download" data-id="' + esc(s.id) + '">Download</button></td>' +
                        '</tr>';
                });
                $tbody.html(html || emptyRow('Tidak ada siswa'));
            })
            .fail(function (xhr, status) {
                if (status === 'abort') { return; }
                showToast('Terjadi kesalahan saat mengambil data', 'error');
                $tbody.html(emptyRow('Gagal mengambil data'));
            });
    });

    // Keterangan format file
    var NOTES = {
        pdf: 'PDF vektor ukuran kartu 85,6 &times; 53,98 mm (halaman 1 = depan, halaman 2 = belakang). Teks, garis, dan QR/barcode tetap tajam di resolusi printer berapa pun. <b>Disarankan untuk percetakan.</b>',
        image: 'ZIP berisi PNG lossless sisi depan &amp; belakang, dibuat langsung di browser Anda (tanpa Chrome di server), resolusi tinggi (tiap gambar minimal 2 MB), ukuran cetak 85,6 &times; 53,98 mm. Gunakan Chrome / Edge terbaru untuk hasil terbaik.',
        jpg: 'ZIP berisi JPG kualitas tinggi sisi depan &amp; belakang, dibuat langsung di browser Anda (tanpa Chrome di server), resolusi tinggi (tiap gambar minimal 2 MB), ukuran cetak 85,6 &times; 53,98 mm. JPG berkompresi lossy; PNG lebih disarankan.'
    };
    $('#source_file_type').on('change', function () {
        $('#format-note').html(NOTES[$(this).val()] || '');
    }).trigger('change');

    // Cari siswa (filter di browser, tanpa request)
    $('#search-student').on('input', function () {
        var q = $.trim($(this).val()).toLowerCase();
        $tbody.find('tr.student-row').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
        });
    });

    // 2) Download kartu 1 siswa: PNG 600 DPI (depan + belakang) dalam ZIP
    $tbody.on('click', '.btn-download', function () {
        if (busy) { return; }

        var $btn = $(this);
        var templateId = $('#source_template_id').val();
        if (!templateId) {
            return showToast('Pilih jenis kartu terlebih dahulu', 'error');
        }

        setBusy($btn, true);

        var body = new URLSearchParams();
        body.append('student_ids[]', $btn.data('id'));
        body.append('template_id', templateId);
        var fileType = $('#source_file_type').val();

        // PNG / JPG: digambar di browser (tidak memakai Chrome/Node di server)
        if (fileType === 'image' || fileType === 'jpg') {
            return downloadImagesInBrowser($btn, body, fileType);
        }

        body.append('file_type', fileType);
        if (fileType === 'pdf') {
            body.append('paper_type', 'CR80'); // 1 kartu per halaman, ukuran asli kartu
        }

        // Server mengirim file langsung (tidak disimpan di server); error datang sebagai JSON
        fetch('{{ route("std.student.card.print") }}', {
            method: 'POST',
            cache: 'no-store',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body
        }).then(function (res) {
            var type = res.headers.get('Content-Type') || '';
            if (res.ok && type.indexOf('application/json') === -1) {
                var name = filenameFrom(res.headers.get('Content-Disposition')) || (fileType === 'pdf' ? 'kartu-siswa.pdf' : 'kartu-siswa.zip');
                return res.blob().then(function (blob) { saveBlob(blob, name); });
            }
            return res.json().then(function (json) {
                var msg = json.message || 'Terjadi kesalahan saat membuat kartu siswa';
                if (res.status === 422 && json.errors) {
                    msg = Object.values(json.errors)[0][0];
                }
                throw new Error(msg);
            });
        }).catch(function (err) {
            var msg = (err && err.name === 'SyntaxError') ? 'Terjadi kesalahan saat membuat kartu siswa' : (err && err.message);
            showToast(msg || 'Terjadi kesalahan saat membuat kartu siswa', 'error');
        }).then(function () {
            setBusy($btn, false);
        });
    });

    // PNG/JPG: server hanya mengirim HTML + CSS kartu; gambar dibuat di browser lalu dikemas ZIP
    function downloadImagesInBrowser($btn, body, fileType) {
        if (!window.StudentCardCapture) {
            showToast('Skrip pembuat gambar kartu tidak termuat. Muat ulang halaman.', 'error');
            return setBusy($btn, false);
        }

        $btn.text('Menyiapkan...');

        fetch('{{ route("std.student.card.render") }}', {
            method: 'POST',
            cache: 'no-store',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body
        }).then(function (res) {
            return res.json().then(function (json) {
                if (!res.ok || !json.status) {
                    var msg = json.message || 'Gagal menyiapkan data kartu';
                    if (res.status === 422 && json.errors) {
                        msg = Object.values(json.errors)[0][0];
                    }
                    throw new Error(msg);
                }
                return json.data;
            });
        }).then(function (data) {
            return StudentCardCapture.generate(data, {
                format: fileType === 'jpg' ? 'jpg' : 'png',
                onProgress: function (done, total) { $btn.text('Membuat ' + done + '/' + total + '...'); }
            });
        }).then(function (result) {
            saveBlob(result.blob, result.filename);
        }).catch(function (err) {
            showToast((err && err.message) || 'Terjadi kesalahan saat membuat gambar kartu', 'error');
        }).then(function () {
            setBusy($btn, false);
        });
    }

    // Satu proses pada satu waktu: pembuatan kartu berat, jangan ditumpuk
    function setBusy($btn, on) {
        busy = on;
        $('.btn-download').prop('disabled', on);
        $btn.text(on ? 'Memproses...' : 'Download');
    }

    function filenameFrom(header) {
        if (!header) { return ''; }
        var m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(header);
        return m ? decodeURIComponent(m[1]) : '';
    }

    function saveBlob(blob, name) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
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
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">{{ $title }}</h2>
        </div>
    </div>

    <div class="grid box p-5 pt-5 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 lg:col-span-4">
            <label class="form-label">Pilih Kelas</label>
            <select id="source_class_id" class="form-control">
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelas as $k)
                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="intro-y col-span-12 lg:col-span-4">
            <label class="form-label">Jenis Kartu</label>
            <select id="source_template_id" class="form-control">
                @forelse($templates as $t)
                    <option value="{{ $t->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $t->name }}</option>
                @empty
                    <option value="">-- Belum ada template aktif --</option>
                @endforelse
            </select>
        </div>

        <div class="intro-y col-span-12 lg:col-span-4">
            <label class="form-label">Format File</label>
            <select id="source_file_type" class="form-control">
                <option value="pdf" selected>PDF (vektor, disarankan untuk cetak)</option>
                <option value="image">PNG (ZIP, lossless)</option>
                <option value="jpg">JPG (ZIP)</option>
            </select>
        </div>

        <div class="intro-y col-span-12 lg:col-span-4">
            <label class="form-label">Cari Siswa</label>
            <input type="text" id="search-student" class="form-control" placeholder="Nama atau NIS">
        </div>

        <div class="intro-y col-span-12 mt-2">
            <div class="table-responsive">
                <table class="table table-sm" id="students-table">
                    <thead>
                        <tr>
                            <th class="w-10">No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="6">Silakan pilih kelas untuk menampilkan siswa</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="text-slate-500 mt-3" id="format-note"></div>
        </div>
    </div>
</div>
@endsection