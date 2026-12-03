@extends('layouts.app')

@section('title')
    {{ $title }} - {{ $role->name }}
@endsection

@section('css')
    <style>
        .perm-table th, .perm-table td { vertical-align: middle; }
        .perm-group td { background: rgba(100, 116, 139, .12); font-weight: 600; }
        .perm-na { color: #cbd5e1; }
    </style>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

            // ---- centang massal -------------------------------------------------
            // per baris
            $('.chk-row').on('change', function() {
                $(this).closest('tr').find('.chk-perm:not(:disabled)').prop('checked', this.checked);
                refreshHeads();
            });
            // per kolom (aksi)
            $('.chk-col').on('change', function() {
                var action = $(this).data('action');
                $('.chk-perm[data-action="' + action + '"]:not(:disabled)').prop('checked', this.checked);
                refreshHeads();
            });
            // per grup
            $('.chk-group').on('change', function() {
                var g = $(this).data('group');
                $('tr[data-group="' + g + '"]').find('.chk-perm:not(:disabled), .chk-row').prop('checked', this.checked);
                refreshHeads();
            });
            // semua
            $('#chk-all').on('change', function() {
                $('.chk-perm:not(:disabled), .chk-row, .chk-col, .chk-group').prop('checked', this.checked);
            });
            // mencentang create/edit/delete otomatis mencentang view pada baris yang sama
            $('.chk-perm').on('change', function() {
                if (this.checked && $(this).data('action') !== 'view') {
                    $(this).closest('tr').find('.chk-perm[data-action="view"]:not(:disabled)').prop('checked', true);
                }
                if (!this.checked && $(this).data('action') === 'view') {
                    $(this).closest('tr').find('.chk-perm').prop('checked', false);
                }
                refreshHeads();
            });

            function refreshHeads() {
                $('tr[data-group]').each(function() {
                    var $p = $(this).find('.chk-perm:not(:disabled)');
                    $(this).find('.chk-row').prop('checked', $p.length > 0 && $p.filter(':checked').length === $p.length);
                });
                $('.chk-group').each(function() {
                    var $rows = $('tr[data-group="' + $(this).data('group') + '"]').find('.chk-perm:not(:disabled)');
                    $(this).prop('checked', $rows.length > 0 && $rows.filter(':checked').length === $rows.length);
                });
                $('.chk-col').each(function() {
                    var $c = $('.chk-perm[data-action="' + $(this).data('action') + '"]:not(:disabled)');
                    $(this).prop('checked', $c.length > 0 && $c.filter(':checked').length === $c.length);
                });
            }
            refreshHeads();

            // ---- simpan ---------------------------------------------------------
            $('#form-permission').on('submit', function(e) {
                e.preventDefault();
                var $btn = $('#btn-save').prop('disabled', true).text('Menyimpan...');
                $.ajax({
                    type: 'POST',
                    url: '{{ route('sys.roles.permissions.update', $role->id) }}',
                    data: $(this).serialize(),
                    success: function(res) {
                        Swal.fire('Berhasil', res.message, 'success');
                    },
                    error: function(err) {
                        var msg = (err.responseJSON && (err.responseJSON.message || err.responseJSON.error)) || 'Terjadi kesalahan.';
                        Swal.fire('Gagal', msg, 'error');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('Simpan Hak Akses');
                    }
                });
            });

            // ---- sinkron menu ---------------------------------------------------
            $('#btn-sync').on('click', function() {
                $.ajax({
                    type: 'POST',
                    url: '{{ route('sys.roles.permissions.sync') }}',
                    success: function(res) {
                        Swal.fire('Selesai', res.message, 'success').then(function() { location.reload(); });
                    },
                    error: function(err) {
                        Swal.fire('Gagal', (err.responseJSON && err.responseJSON.message) || 'Terjadi kesalahan.', 'error');
                    }
                });
            });
        });
    </script>
@endsection

@section('content')
<div class="content">
    <div class="grid box p-5 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 flex flex-col sm:flex-row items-center">
            <h2 class="text-lg font-medium mr-auto">
                Hak Akses Role: <span class="text-primary">{{ $role->name }}</span>
            </h2>
            <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
                <button type="button" id="btn-sync" class="btn btn-outline-secondary mr-2" title="Buat permission untuk menu baru di mainMenu()">
                    <i class="fa fa-sync mr-2"></i> Sinkron Menu
                </button>
                <a href="{{ route('sys.roles') }}" class="btn btn-outline-secondary">
                    <i class="fa fa-arrow-left mr-2"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    @if ($locked)
        <div class="alert alert-warning-soft show mt-5" role="alert">
            Role utama memiliki akses penuh ke seluruh menu dan tidak perlu diatur.
        </div>
    @endif

    <form id="form-permission" class="mt-5">
        @csrf
        <div class="box p-5 intro-y overflow-auto lg:overflow-visible">
            <table class="table table-bordered perm-table w-full">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">
                            <label class="flex items-center">
                                <input type="checkbox" id="chk-all" class="form-check-input mr-2" @disabled($locked)>
                                Menu
                            </label>
                        </th>
                        @foreach ($actions as $key => $label)
                            <th class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center">
                                    <input type="checkbox" class="chk-col form-check-input mr-2" data-action="{{ $key }}" @disabled($locked)>
                                    {{ $label }}
                                </label>
                            </th>
                        @endforeach
                        <th class="text-center whitespace-nowrap">Semua</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group => $leaves)
                        @php $gkey = \Illuminate\Support\Str::slug($group); @endphp
                        <tr class="perm-group">
                            <td colspan="{{ count($actions) + 2 }}">
                                <label class="inline-flex items-center">
                                    <input type="checkbox" class="chk-group form-check-input mr-2" data-group="{{ $gkey }}" @disabled($locked)>
                                    {{ $group }}
                                </label>
                            </td>
                        </tr>
                        @foreach ($leaves as $leaf)
                            <tr data-group="{{ $gkey }}">
                                <td class="pl-8">{{ $leaf['label'] }}
                                    <div class="text-xs text-slate-400">{{ $leaf['route'] }}</div>
                                </td>
                                @foreach ($actions as $key => $label)
                                    <td class="text-center">
                                        @if (in_array($key, $leaf['actions'], true))
                                            @php $name = $leaf['route'] . '.' . $key; @endphp
                                            <input type="checkbox" name="permissions[]" value="{{ $name }}"
                                                   class="chk-perm form-check-input" data-action="{{ $key }}"
                                                   @checked(in_array($name, $granted, true)) @disabled($locked)>
                                        @else
                                            <span class="perm-na">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center">
                                    <input type="checkbox" class="chk-row form-check-input" @disabled($locked)>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach

                    @if (count($custom))
                        <tr class="perm-group">
                            <td colspan="{{ count($actions) + 2 }}">Permission lain (di luar menu)</td>
                        </tr>
                        @foreach ($custom as $name)
                            <tr>
                                <td class="pl-8" colspan="{{ count($actions) + 2 }}">
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="permissions[]" value="{{ $name }}"
                                               class="form-check-input mr-2"
                                               @checked(in_array($name, $granted, true)) @disabled($locked)>
                                        {{ $name }}
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>

            @unless ($locked)
                <div class="mt-5 text-right">
                    <button type="submit" id="btn-save" class="btn btn-custom-warning w-48">Simpan Hak Akses</button>
                </div>
            @endunless
        </div>
    </form>
</div>
@endsection
