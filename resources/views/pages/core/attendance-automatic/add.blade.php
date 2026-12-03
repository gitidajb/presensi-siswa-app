@include($viewDir . '_aaf-styles')
@include($viewDir . '_aaf-picker-js')
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="aaf-head">
                        <span class="aaf-head-ico"><i class="fa fa-user-clock"></i></span>
                        <div>
                            <h2>Tambah {{ $title }}</h2>
                            <p>Atur status presensi otomatis dan pilih siswa yang ikut serta.</p>
                        </div>
                    </div>
                    <form action="" id="form-add" enctype="multipart/form-data" method="post">
                        @csrf
                        <div class="aaf-grid">
                            <div>
                                <div class="aaf-sec">
                                    <div class="aaf-sec-title"><i class="fa fa-pen"></i> Informasi</div>
                                    <div>
                                        <label for="input-add-name" class="form-label">Nama</label>
                                        <input id="input-add-name" name="name" type="text" class="form-control"
                                            placeholder="Presensi Otomatis Kelas X">
                                        <div class="form-help text-danger err err-name"></div>
                                    </div>
                                    <div class="mt-3">
                                        <label for="input-add-description" class="form-label">Deskripsi <span
                                                class="aaf-opt">(opsional)</span></label>
                                        <textarea id="input-add-description" name="description" rows="2" class="form-control"
                                            placeholder="Catatan singkat tentang aturan ini"></textarea>
                                        <div class="form-help text-danger err err-description"></div>
                                    </div>
                                </div>

                                <div class="aaf-sec">
                                    <div class="aaf-sec-title"><i class="fa fa-calendar-alt"></i> Periode</div>
                                    <div class="grid grid-cols-12 gap-3">
                                        <div class="col-span-12 sm:col-span-6">
                                            <label for="input-add-start_date" class="form-label">Tanggal Mulai <span
                                                    class="aaf-opt">(opsional)</span></label>
                                            <input id="input-add-start_date" name="start_date" type="date"
                                                class="form-control">
                                            <div class="form-help text-danger err err-start_date"></div>
                                        </div>
                                        <div class="col-span-12 sm:col-span-6">
                                            <label for="input-add-end_date" class="form-label">Tanggal Selesai <span
                                                    class="aaf-opt">(opsional)</span></label>
                                            <input id="input-add-end_date" name="end_date" type="date"
                                                class="form-control">
                                            <div class="form-help text-danger err err-end_date"></div>
                                        </div>
                                    </div>
                                    <div class="form-help text-slate-500 mt-2">Kosongkan bila berlaku terus-menerus
                                        tanpa batas tanggal.</div>
                                </div>

                                <div class="aaf-sec">
                                    <div class="aaf-sec-title"><i class="fa fa-clipboard-check"></i> Status Presensi
                                    </div>
                                    <div class="aaf-status">
                                        <label style="--c:#16a34a;--bg:rgba(22,163,74,.10);--ring:rgba(22,163,74,.16)">
                                            <input type="radio" name="status" value="Hadir"
                                                id="input-add-status-Hadir" checked>
                                            <div class="aaf-status-card"><span class="aaf-status-ico"><i
                                                        class="fa fa-check"></i></span>
                                                <div><b>Hadir</b><small>Tercatat hadir</small></div>
                                            </div>
                                        </label>
                                        <label style="--c:#2563eb;--bg:rgba(37,99,235,.10);--ring:rgba(37,99,235,.16)">
                                            <input type="radio" name="status" value="Izin"
                                                id="input-add-status-Izin">
                                            <div class="aaf-status-card"><span class="aaf-status-ico"><i
                                                        class="fa fa-envelope-open-text"></i></span>
                                                <div><b>Izin</b><small>Tercatat izin</small></div>
                                            </div>
                                        </label>
                                        <label style="--c:#d97706;--bg:rgba(217,119,6,.10);--ring:rgba(217,119,6,.16)">
                                            <input type="radio" name="status" value="Lambat"
                                                id="input-add-status-Lambat">
                                            <div class="aaf-status-card"><span class="aaf-status-ico"><i
                                                        class="fa fa-clock"></i></span>
                                                <div><b>Lambat</b><small>Tercatat terlambat</small></div>
                                            </div>
                                        </label>
                                        <label
                                            style="--c:#7c3aed;--bg:rgba(124,58,237,.10);--ring:rgba(124,58,237,.16)">
                                            <input type="radio" name="status" value="Bebas"
                                                id="input-add-status-Bebas">
                                            <div class="aaf-status-card"><span class="aaf-status-ico"><i
                                                        class="fa fa-umbrella-beach"></i></span>
                                                <div><b>Bebas</b><small>Bebas presensi</small></div>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="form-help text-danger err err-status"></div>
                                </div>

                                <div class="aaf-sec">
                                    <div class="aaf-sec-title"><i class="fa fa-calendar-week"></i> Hari Aktif
                                        <span style="margin-left:auto;text-transform:none;letter-spacing:0">
                                            <button type="button" class="aaf-quick"
                                                onclick="aafDays('add', 'all')">Semua</button>
                                            <button type="button" class="aaf-quick"
                                                onclick="aafDays('add', 'weekdays')">Senin-Jumat</button>
                                        </span>
                                    </div>
                                    <div class="aaf-days">
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Senin" class="input-add-day"><span>Senin</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Selasa" class="input-add-day"><span>Selasa</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Rabu" class="input-add-day"><span>Rabu</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Kamis" class="input-add-day"><span>Kamis</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Jumat" class="input-add-day"><span>Jumat</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Sabtu" class="input-add-day"><span>Sabtu</span></label>
                                        <label class="aaf-day"><input type="checkbox" name="active_days[]"
                                                value="Minggu" class="input-add-day"><span>Minggu</span></label>
                                    </div>
                                    <div class="form-help text-danger err err-active_days"></div>
                                </div>

                                <div class="aaf-sec">
                                    <label class="aaf-switch">
                                        <span><b>Aktifkan aturan</b><small>Aturan nonaktif tidak dijalankan saat
                                                presensi otomatis.</small></span>
                                        <input id="input-add-is_active" name="is_active" type="checkbox"
                                            value="1" checked>
                                        <span class="aaf-switch-track"></span>
                                    </label>
                                    <div class="form-help text-danger err err-is_active"></div>
                                </div>
                            </div>

                            <div>
                                @include($viewDir . '_aaf-student-picker', ['prefix' => 'add'])
                            </div>
                        </div>

                        <div class="aaf-foot">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel"
                                class="btn btn-outline-secondary w-24">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add"
                                class="btn btn-add btn-custom-warning" style="min-width:7rem"><i
                                    class="fa fa-save mr-2"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        window.aafAdd = AAFPicker('add');

        $('#form-add').on('submit', function(e) {
            e.preventDefault();
            $('[name=_token]').val('{{ csrf_token() }}');
            aafAdd.sync(); // student_ids[] dari semua siswa terpilih
            $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
            $('.err').text('');
            $.ajax({
                type: 'POST',
                data: new FormData(this),
                processData: false,
                contentType: false,
                cache: false,
                url: '{{ route('core.attendance-automatic.store') }}',
                success: function(response) {
                    if (response.status == true) {
                        $('#datatable').DataTable().ajax.reload();
                        $('#btn-add-cancel').click();
                    } else {
                        $.each(response.errors ?? {}, function(key, value) {
                            $('.err-' + key).text(value[0]);
                        })
                    }
                    $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning')
                        .html('<i class="fa fa-save mr-2"></i> Simpan');
                },
                error: function(err) {
                    $.each(err.responseJSON.errors ?? {}, function(key, value) {
                        // error array "student_ids.0" -> tampilkan di field student_ids
                        $('.err-' + key.split('.')[0]).text(value[0]);
                    })
                    $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning')
                        .html('<i class="fa fa-save mr-2"></i> Simpan');
                },
            })
        })

    })

    // Pintasan hari aktif: semua hari / Senin-Jumat
    window.aafDays = window.aafDays || function(prefix, mode) {
        var weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $('.input-' + prefix + '-day').each(function() {
            $(this).prop('checked', mode === 'all' || weekdays.indexOf($(this).val()) !== -1);
        });
    };

    function add() {
        $('#form-add')[0].reset();
        aafAdd.reset();
        $('#input-add-is_active').prop('checked', true);
        $('#input-add-status-Hadir').prop('checked', true);
        $('.input-add-day').prop('checked', true); // default: semua hari aktif
        $('.err').text('');
    }
</script>
