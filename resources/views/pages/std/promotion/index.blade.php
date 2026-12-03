@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')

@endsection

@section('js')
<script>
$(document).ready(function(){
    // Select all / deselect all
    $('#select-all-students').change(function(){
        $('input[name="student_ids[]"]').prop('checked', this.checked);
    });

    // Uncheck "select all" if any student is unchecked
    $(document).on('change', 'input[name="student_ids[]"]', function(){
        var totalCheckboxes = $('input[name="student_ids[]"]').length;
        var checkedCheckboxes = $('input[name="student_ids[]"]:checked').length;
        $('#select-all-students').prop('checked', totalCheckboxes === checkedCheckboxes && totalCheckboxes > 0);
    });

    // Tampilkan siswa berdasarkan kelas sumber
    $('#source_class_id').change(function(e){
        e.preventDefault();
        var classId = $('#source_class_id').val();
        if (!classId) {
            showToast('Pilih kelas sumber terlebih dahulu', 'error');
            return;
        }
        $('#students-table tbody').html('<tr><td colspan="5">Loading...</td></tr>');
        $.post('{{ route("std.student.promotion.students") }}', {
            _token: '{{ csrf_token() }}',
            class_id: classId
        }, function(res){
            if (!res.status) {
                showToast(res.message || 'Gagal mengambil data', 'error');
                $('#students-table tbody').html('');
                return;
            }
            var html = '';
            $.each(res.data, function(i, s){
                html += '<tr>'+
                        '<td><input type="checkbox" name="student_ids[]" value="'+s.id+'"></td>'+
                        '<td>'+ (s.name || '') +'</td>'+
                        '<td>'+ (s.nisn || '') +'</td>'+
                        '<td>'+ (s.class_room_latest ? s.class_room_latest.class.name : '') +'</td>'+
                        '<td>'+ (s.status || '') +'</td>'+
                        '</tr>';
            });
            if (html == '') html = '<tr><td colspan="5">Tidak ada siswa</td></tr>';
            $('#students-table tbody').html(html);
        }).fail(function(err){
            showToast('Terjadi kesalahan saat mengambil data', 'error');
            $('#students-table tbody').html('');
        });
    });

    // Submit promotion
    $('#form-promotion').submit(function(e){
        e.preventDefault();
        var studentIds = [];
        $('input[name="student_ids[]"]:checked').each(function(){ studentIds.push($(this).val()); });
        if (studentIds.length == 0) {
            showToast('Pilih minimal 1 siswa untuk ditetapkan', 'error');
            return;
        }
        var target = $('#target_class_id').val();
        if (!target) { 
            showToast('Pilih kelas tujuan', 'error');
            return; 
        }

        $('#btn-promote').prop('disabled', true).text('Processing...');

        $.post('{{ route("std.student.promotion.submit") }}', {
            _token: '{{ csrf_token() }}',
            student_ids: studentIds,
            target_class_id: target
        }, function(res){
            $('#btn-promote').prop('disabled', false).text('Tetapkan');
            if (!res.status) {
                showToast(res.message || 'Gagal', 'error');
                return;
            }
            showToast('Berhasil menetapkan ' + (res.data.updated || 0) + ' siswa.', 'success');
            // reload list
            $('#source_class_id').change();
        }).fail(function(err){
            $('#btn-promote').prop('disabled', false).text('Tetapkan');
            showToast('Terjadi kesalahan saat memproses penetapan', 'error');
        });
    });
});

// Helper function untuk Toastify
function showToast(message, type) {
    var toastClass = type === 'success' ? 'toastify-success' : 'toastify-error';
    var title = type === 'success' ? 'Sukses!' : 'Error!';
    
    var toastEl = '<div class="toastify ' + toastClass + ' toastify-right on toastify-top" style="transform: translate(0px, 0px); top: 15px;">'+
                  '<div class="toastify-content flex">'+
                  '<div class="ml-4 mr-4">'+
                  '<div class="font-medium ' + (type === 'success' ? 'text-success' : 'text-danger') + '">' + title + '</div>'+
                  '<div class="text-slate-500 mt-1">' + message + '</div>'+
                  '</div>'+
                  '</div>'+
                  '<span class="toast-close">✖</span>'+
                  '</div>';
    
    var $toast = $(toastEl);
    $toast.find('.toast-close').on('click', function(){
        $toast.removeClass('on').addClass('hide');
        setTimeout(function(){ $toast.remove(); }, 300);
    });
    
    $('body').append($toast);
    
    setTimeout(function(){
        $toast.removeClass('on').addClass('hide');
        setTimeout(function(){ $toast.remove(); }, 300);
    }, 3000);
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
        <div class="intro-y col-span-12 lg:col-span-6">
            <label class="form-label">Pilih Kelas</label>
            <select id="source_class_id" class="form-control">
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelas as $k)
                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="intro-y col-span-12 lg:col-span-6">
            <label class="form-label">Pilih Kelas Tujuan</label>
            <select id="target_class_id" class="form-control">
                <option value="">-- Pilih Kelas Tujuan --</option>
                @foreach($kelas as $k)
                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="intro-y col-span-12 mt-4">
            <form id="form-promotion">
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
                                <th>Nama</th>
                                <th>NIS</th>
                                <th>Kelas</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5">Silakan pilih kelas dan kelas tujuan</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button id="btn-promote" class="btn btn-success text-white">Tetapkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
