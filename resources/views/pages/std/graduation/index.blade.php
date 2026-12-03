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
            // Select all / deselect all
            $('#select-all-students').change(function() {
                $('input[name="student_ids[]"]').prop('checked', this.checked);
            });

            // Uncheck "select all" if any student is unchecked
            $(document).on('change', 'input[name="student_ids[]"]', function() {
                var totalCheckboxes = $('input[name="student_ids[]"]').length;
                var checkedCheckboxes = $('input[name="student_ids[]"]:checked').length;
                $('#select-all-students').prop('checked', totalCheckboxes === checkedCheckboxes &&
                    totalCheckboxes > 0);
            });

            // Tampilkan siswa berdasarkan kelas
            $('#source_class_id').change(function(e) {
                e.preventDefault();
                var classId = $('#source_class_id').val();
                $('#select-all-students').prop('checked', false);
                if (!classId) {
                    $('#students-tables tbody').html(
                        '<tr><td colspan="5">Silakan pilih kelas untuk menampilkan siswa</td></tr>');
                    return;
                }
                $('#students-tables tbody').html('<tr><td colspan="5">Loading...</td></tr>');
                $.post('{{ route('std.student.graduation.students') }}', {
                    _token: '{{ csrf_token() }}',
                    class_id: classId
                }, function(res) {
                    if (!res.status) {
                        showToast(res.message || 'Gagal mengambil data', 'error');
                        $('#students-tables tbody').html('');
                        return;
                    }
                    var html = '';
                    $.each(res.data, function(i, s) {
                        html += '<tr>' +
                            '<td><input type="checkbox" name="student_ids[]" value="' +
                            escHtml(s.id) + '"></td>' +
                            '<td>' + escHtml(s.name || '') + '</td>' +
                            '<td>' + escHtml(s.class_name || '-') + '</td>' +
                            '<td>' + escHtml(s.nipd || '-') + '</td>' +
                            '<td>' + escHtml(s.nisn || '-') + '</td>' +
                            '<td>' + escHtml(s.tanggal_lulus || '-') + '</td>' +
                            '<td>' + escHtml(s.tetala || '-') + '</td>' +
                            '<td>' + escHtml(s.gender || '-') + '</td>' +
                            '<td>' + escHtml(s.no_telp || '-') + '</td>' +
                            '</tr>';
                    });
                    if (html == '') html =
                        '<tr><td colspan="5">Tidak ada siswa aktif di kelas ini</td></tr>';
                    $('#students-tables tbody').html(html);
                }).fail(function(err) {
                    showToast('Terjadi kesalahan saat mengambil data', 'error');
                    $('#students-tables tbody').html('');
                });
            });

            // Submit graduation
            $('#form-graduation').submit(function(e) {
                e.preventDefault();
                var studentIds = [];
                $('input[name="student_ids[]"]:checked').each(function() {
                    studentIds.push($(this).val());
                });
                if (studentIds.length == 0) {
                    showToast('Pilih minimal 1 siswa untuk ditandai lulus', 'error');
                    return;
                }

                Swal.fire({
                    title: 'Tetapkan Lulus?',
                    html: 'Sebanyak <b>' + studentIds.length +
                        '</b> siswa akan ditetapkan <b>LULUS</b> dan berpindah ke daftar siswa lulus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d97706',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, Tetapkan Lulus',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then(function(result) {
                    if (!result.isConfirmed) {
                        return;
                    }
                    submitGraduation(studentIds);
                });
            });
        });

        function submitGraduation(studentIds) {
            $('#btn-graduate').prop('disabled', true).text('Processing...');

            $.post('{{ route('std.student.graduation.submit') }}', {
                _token: '{{ csrf_token() }}',
                student_ids: studentIds
            }, function(res) {
                $('#btn-graduate').prop('disabled', false).html(
                    '<i class="fa fa-check mr-2"></i>Tetapkan Lulus');
                if (!res.status) {
                    showToast(res.message || 'Gagal', 'error');
                    return;
                }
                showToast('Berhasil menandai ' + (res.data.updated || 0) +
                    ' siswa sebagai lulus.' + (res.data.skipped ? ' (' + res.data.skipped +
                        ' dilewati karena bukan siswa aktif)' : ''), 'success');
                // reload list
                $('#source_class_id').change();
                // segarkan daftar siswa lulus
                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().ajax.reload(null, false);
                }
            }).fail(function(err) {
                $('#btn-graduate').prop('disabled', false).html(
                    '<i class="fa fa-check mr-2"></i>Tetapkan Lulus');
                var msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON
                    .message : 'Terjadi kesalahan saat memproses kelulusan';
                showToast(msg, 'error');
                $('#source_class_id').change();
            });
        }

        function escHtml(v) {
            return $('<div>').text(v == null ? '' : String(v)).html();
        }

        // Helper function untuk Toastify
        function showToast(message, type) {
            var toastClass = type === 'success' ? 'toastify-success' : 'toastify-error';
            var title = type === 'success' ? 'Sukses!' : 'Error!';

            var toastEl = '<div class="toastify ' + toastClass +
                ' toastify-right on toastify-top" style="transform: translate(0px, 0px); top: 15px;">' +
                '<div class="toastify-content flex">' +
                '<div class="ml-4 mr-4">' +
                '<div class="font-medium ' + (type === 'success' ? 'text-success' : 'text-danger') + '">' + title +
                '</div>' +
                '<div class="text-slate-500 mt-1">' + escHtml(message) + '</div>' +
                '</div>' +
                '</div>' +
                '<span class="toast-close">✖</span>' +
                '</div>';

            var $toast = $(toastEl);
            $toast.find('.toast-close').on('click', function() {
                $toast.removeClass('on').addClass('hide');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            });

            $('body').append($toast);

            setTimeout(function() {
                $toast.removeClass('on').addClass('hide');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            }, 3000);
        }
    </script>

    {{-- modal Detail Kelulusan (khusus siswa lulus, memuat seluruh histori pelanggaran & prestasi) --}}
    @include($viewDir . 'detail')
@endsection

@section('content')
    <div class="content">
        <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
                <h2 class="intro-y text-lg font-medium mt-5">{{ $title }}</h2>
            </div>
        </div>

        {{-- ============ 1. PENETAPAN KELULUSAN (calon lulus) ============ --}}
        <div class="grid box p-5 pt-5 grid-cols-12 gap-6 mt-5" style="border-left: 5px solid #d97706;">
            <div class="intro-y col-span-12">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-medium">1. Penetapan Kelulusan</h2>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full" style="background:#fef3c7;color:#92400e">Calon
                        Lulus</span>
                </div>
                <p class="text-slate-500 text-sm mt-1">Pilih kelas, centang siswa yang akan diluluskan, lalu klik
                    <b>Tetapkan Lulus</b>. Hanya siswa yang belum berstatus Lulus yang tampil di sini.</p>
            </div>
            <div class="intro-y col-span-12 lg:col-span-6">
                <label class="form-label">Pilih Kelas</label>
                <select id="source_class_id" class="form-control">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach ($kelas as $k)
                        <option value="{{ $k->id }}">{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="intro-y col-span-12 mt-4">
                <form id="form-graduation">
                    <div class="table-responsive">
                        <table class="table table-sm" id="students-tables">
                            <thead></thead>
                            <tbody>
                                <tr>
                                    <td colspan="5">Silakan pilih kelas untuk menampilkan siswa</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <div class="mb-3">
                            <label class="checkbox">
                                <input type="checkbox" id="select-all-students">
                                <span class="checkbox-title">Pilih Semua</span>
                            </label>
                        </div>
                        <button id="btn-graduate" class="btn btn-warning text-white"><i class="fa fa-check mr-2"></i>Tetapkan Lulus</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ============ 2. DAFTAR SISWA LULUS ============ --}}
        <div class="grid box p-5 pt-5 grid-cols-12 gap-6 mt-5" style="border-left: 5px solid #0b6b4b;">
            <div class="intro-y col-span-12">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-medium">2. Daftar Siswa Lulus</h2>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full"
                        style="background:#dcfce7;color:#065f46">Sudah Lulus</span>
                </div>
                <p class="text-slate-500 text-sm mt-1">Siswa yang sudah ditetapkan lulus. Klik ikon <i
                        class="fa fa-graduation-cap"></i> untuk membuka detail kelulusan beserta seluruh histori pelanggaran
                    dan prestasi.</p>
            </div>
            <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>
@endsection
