@extends('layouts.app')

@section('title')
    {{ $schedule ? 'Ubah' : 'Tambah' }} {{ $title }}
@endsection

@php
    $classOptions = $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values();
    // Data awal slot untuk JS (edit) atau satu slot kosong (tambah).
    $initialSlots = $schedule
        ? $schedule->slots->map(fn ($s) => [
            'id'            => $s->id,
            'min_check_in'  => substr($s->min_check_in, 0, 5),
            'start_time'    => substr($s->start_time, 0, 5),
            'end_time'      => substr($s->end_time, 0, 5),
            'max_check_out' => substr($s->max_check_out, 0, 5),
            'class_ids'     => $s->classes->pluck('id')->values(),
        ])->values()
        : collect([[
            'id' => null, 'min_check_in' => '', 'start_time' => '', 'end_time' => '', 'max_check_out' => '', 'class_ids' => [],
        ]]);
@endphp

@section('js')
<script>
$(document).ready(function () {
    var CLASSES = @json($classOptions);
    var slots   = @json($initialSlots);
    var saveUrl = '{{ route("core.special-schedules.update", $schedule?->id) }}';
    var backUrl = '{{ route("core.special-schedules") }}';

    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

    // Rombel yang sudah dipilih di slot lain dinonaktifkan (satu rombel = satu slot).
    function usedElsewhere(idx) {
        var used = {};
        slots.forEach(function (s, i) { if (i !== idx) { (s.class_ids || []).forEach(function (c) { used[c] = i + 1; }); } });
        return used;
    }

    function render() {
        var html = slots.map(function (s, i) {
            var used = usedElsewhere(i);
            var classes = CLASSES.map(function (c) {
                var checked  = (s.class_ids || []).indexOf(c.id) !== -1;
                var disabled = used[c.id] ? ' disabled' : '';
                var hint     = used[c.id] ? ' <span class="text-slate-400 text-xs">(slot ' + used[c.id] + ')</span>' : '';
                return '<label class="gap-2 p-1 btn btn-left ' + (used[c.id] ? ' opacity-50 cursor-not-allowed ' : 'btn-outline-primary') + '">' +
                    '<input type="checkbox" class="form-check-input cls" data-i="' + i + '" value="' + c.id + '"' + (checked ? ' checked' : '') + disabled + '> ' +
                    '<span>' + esc(c.name) + hint + '</span></label>';
            }).join('');

            function timeField(key, label) {
                return '<div class="col-span-12 sm:col-span-3"><label class="form-label">' + label + '</label>' +
                    '<input type="time" class="form-control tf" data-i="' + i + '" data-k="' + key + '" value="' + esc(s[key]) + '">' +
                    '<div class="form-help text-danger err err-slots-' + i + '-' + key + '"></div></div>';
            }

            return '<div class="box p-5 mt-4 border border-slate-200">' +
                '<div class="flex items-center mb-3"><h3 class="font-medium mr-auto">Slot ' + (i + 1) + '</h3>' +
                (slots.length > 1 ? '<button type="button" class="btn btn-danger-soft btn-sm rm" data-i="' + i + '"><i class="fa fa-trash mr-1"></i> Hapus slot</button>' : '') + '</div>' +
                '<div class="grid grid-cols-12 gap-3">' +
                    timeField('min_check_in', 'Min Check In') +
                    timeField('start_time', 'Jam Mulai (batas tepat waktu)') +
                    timeField('end_time', 'Jam Selesai (Check Out dibuka)') +
                    timeField('max_check_out', 'Max Check Out') +
                '</div>' +
                '<label class="form-label mt-4">Rombel</label>' +
                '<div class="grid grid-cols-8 sm:grid-cols-6 lg:grid-cols-2 gap-3 max-h-60 overflow-auto border rounded p-3">' + classes + '</div>' +
                '<div class="form-help text-danger err err-slots-' + i + '-class_ids"></div>' +
            '</div>';
        }).join('');
        $('#slots').html(html);
    }

    $('#slots').on('input change', '.tf', function () {
        slots[$(this).data('i')][$(this).data('k')] = $(this).val();
    });
    $('#slots').on('change', '.cls', function () {
        var i = $(this).data('i'), v = parseInt($(this).val(), 10), list = slots[i].class_ids || [];
        slots[i].class_ids = this.checked ? list.concat([v]) : list.filter(function (x) { return x !== v; });
        render();
    });
    $('#slots').on('click', '.rm', function () { slots.splice($(this).data('i'), 1); render(); });
    $('#btn-add-slot').on('click', function () {
        slots.push({ id: null, min_check_in: '', start_time: '', end_time: '', max_check_out: '', class_ids: [] });
        render();
    });

    $('#form-special').on('submit', function (e) {
        e.preventDefault();
        $('#form-special .err').text('');
        var btn = $('#btn-save').prop('disabled', true).text('Menyimpan...');

        var payload = {
            name: $('#name').val(), description: $('#description').val(),
            start_date: $('#start_date').val(), end_date: $('#end_date').val(),
            is_active: $('#is_active').val(), slots: slots
        };

        $.ajax({
            type: 'POST', url: saveUrl, data: JSON.stringify(payload), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (r) {
                if (r.status) { window.location.href = backUrl; } else { Swal.fire('Gagal', r.message, 'error'); }
            },
            error: function (err) {
                var json = err.responseJSON || {};
                if (json.errors) {
                    var general = [];
                    $.each(json.errors, function (key, value) {
                        var m = key.match(/^slots\.(\d+)\.(\w+)$/);
                        var target = $('.err-' + key.replace(/\./g, '-'));
                        if (target.length) { target.text(value[0]); } else { general.push(value[0]); }
                    });
                    if (general.length) { Swal.fire('Periksa kembali', general.join('<br>'), 'warning'); }
                } else {
                    Swal.fire('Gagal', json.message || 'Terjadi kesalahan.', 'error');
                }
            },
            complete: function () { btn.prop('disabled', false).text('Simpan'); }
        });
    });

    render();
});
</script>
@endsection

@section('css')
    <style>
        .opacity-50{
            opacity: 50%;
        }
        .btn-left{
            justify-content: left !important;
        }
        .cursor-not-allowed{
            cursor: not-allowed !important;
        }
    </style>
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12">
            <h2 class="intro-y text-lg font-medium mt-5">{{ $schedule ? 'Ubah' : 'Tambah' }} {{ $title }}</h2>
            <div class="mt-3">
                @include('pages.core.attendance_schedules.partials.tabs', ['active' => 'special'])
            </div>
        </div>
    </div>

    <form id="form-special" class="mt-5" autocomplete="off">
        <div class="box p-5">
            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-6">
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" type="text" class="form-control" placeholder="Ujian Tengah Semester" value="{{ $schedule->name ?? '' }}">
                    <div class="form-help text-danger err err-name"></div>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="is_active" class="form-label">Status</label>
                    <select id="is_active" class="form-control">
                        <option value="1" @selected(($schedule->is_active ?? true))>AKTIF</option>
                        <option value="0" @selected(isset($schedule) && !$schedule->is_active)>NONAKTIF</option>
                    </select>
                    <div class="form-help text-danger err err-is_active"></div>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="start_date" class="form-label">Tanggal Mulai</label>
                    <input id="start_date" type="date" class="form-control" value="{{ optional($schedule?->start_date)->format('Y-m-d') }}">
                    <div class="form-help text-danger err err-start_date"></div>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="end_date" class="form-label">Tanggal Selesai</label>
                    <input id="end_date" type="date" class="form-control" value="{{ optional($schedule?->end_date)->format('Y-m-d') }}">
                    <div class="form-help text-danger err err-end_date"></div>
                </div>
                <div class="col-span-12">
                    <label for="description" class="form-label">Deskripsi <span class="text-slate-400 text-xs">(opsional)</span></label>
                    <textarea id="description" rows="2" class="form-control">{{ $schedule->description ?? '' }}</textarea>
                    <div class="form-help text-danger err err-description"></div>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <h3 class="text-base font-medium">Slot Jam per Rombel</h3>
            <div class="text-slate-500 text-sm mt-1">
                Check in dibuka sejak Min Check In; sebelum Jam Mulai = tepat waktu, setelahnya tetap bisa tetapi Lambat.
                Check out dibuka sejak Jam Selesai sampai Max Check Out. Siswa yang belum check in dicatat check in + out (Lambat).
            </div>
            <div class="form-help text-danger err err-slots"></div>
            <div id="slots"></div>
            <button type="button" id="btn-add-slot" class="btn btn-outline-primary mt-4"><i class="fa fa-plus mr-2"></i> Tambah Slot</button>
        </div>

        <div class="mt-6 text-right">
            <a href="{{ route('core.special-schedules') }}" class="btn btn-outline-secondary w-24 mr-1">Batal</a>
            <button type="submit" id="btn-save" class="btn btn-primary w-24">Simpan</button>
        </div>
    </form>
</div>
@endsection
