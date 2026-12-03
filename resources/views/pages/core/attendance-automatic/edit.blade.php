@include($viewDir.'_aaf-styles')
@include($viewDir.'_aaf-picker-js')
<!-- BEGIN: edit Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="aaf-head">
                      <span class="aaf-head-ico"><i class="fa fa-user-edit"></i></span>
                      <div>
                          <h2>Edit {{ $title }}</h2>
                          <p>Ubah aturan presensi otomatis dan daftar siswa pesertanya.</p>
                      </div>
                  </div>
                  <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="aaf-grid">
                <div>
                    <div class="aaf-sec">
                        <div class="aaf-sec-title"><i class="fa fa-pen"></i> Informasi</div>
                        <div>
                            <label for="input-edit-name" class="form-label">Nama</label>
                            <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Presensi Otomatis Kelas X">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                        <div class="mt-3">
                            <label for="input-edit-description" class="form-label">Deskripsi <span class="aaf-opt">(opsional)</span></label>
                            <textarea id="input-edit-description" name="description" rows="2" class="form-control" placeholder="Catatan singkat tentang aturan ini"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>
                    </div>

                    <div class="aaf-sec">
                        <div class="aaf-sec-title"><i class="fa fa-calendar-alt"></i> Periode</div>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 sm:col-span-6">
                                <label for="input-edit-start_date" class="form-label">Tanggal Mulai <span class="aaf-opt">(opsional)</span></label>
                                <input id="input-edit-start_date" name="start_date" type="date" class="form-control">
                                <div class="form-help text-danger err err-start_date"></div>
                            </div>
                            <div class="col-span-12 sm:col-span-6">
                                <label for="input-edit-end_date" class="form-label">Tanggal Selesai <span class="aaf-opt">(opsional)</span></label>
                                <input id="input-edit-end_date" name="end_date" type="date" class="form-control">
                                <div class="form-help text-danger err err-end_date"></div>
                            </div>
                        </div>
                        <div class="form-help text-slate-500 mt-2">Kosongkan bila berlaku terus-menerus tanpa batas tanggal.</div>
                    </div>

                    <div class="aaf-sec">
                        <div class="aaf-sec-title"><i class="fa fa-clipboard-check"></i> Status Presensi</div>
                        <div class="aaf-status">
                        <label style="--c:#16a34a;--bg:rgba(22,163,74,.10);--ring:rgba(22,163,74,.16)">
                            <input type="radio" name="status" value="Hadir" id="input-edit-status-Hadir">
                            <div class="aaf-status-card"><span class="aaf-status-ico"><i class="fa fa-check"></i></span><div><b>Hadir</b><small>Tercatat hadir</small></div></div>
                        </label>
                        <label style="--c:#2563eb;--bg:rgba(37,99,235,.10);--ring:rgba(37,99,235,.16)">
                            <input type="radio" name="status" value="Izin" id="input-edit-status-Izin">
                            <div class="aaf-status-card"><span class="aaf-status-ico"><i class="fa fa-envelope-open-text"></i></span><div><b>Izin</b><small>Tercatat izin</small></div></div>
                        </label>
                        <label style="--c:#d97706;--bg:rgba(217,119,6,.10);--ring:rgba(217,119,6,.16)">
                            <input type="radio" name="status" value="Lambat" id="input-edit-status-Lambat">
                            <div class="aaf-status-card"><span class="aaf-status-ico"><i class="fa fa-clock"></i></span><div><b>Lambat</b><small>Tercatat terlambat</small></div></div>
                        </label>
                        <label style="--c:#7c3aed;--bg:rgba(124,58,237,.10);--ring:rgba(124,58,237,.16)">
                            <input type="radio" name="status" value="Bebas" id="input-edit-status-Bebas">
                            <div class="aaf-status-card"><span class="aaf-status-ico"><i class="fa fa-umbrella-beach"></i></span><div><b>Bebas</b><small>Bebas presensi</small></div></div>
                        </label>
                        </div>
                        <div class="form-help text-danger err err-status"></div>
                    </div>

                    <div class="aaf-sec">
                        <div class="aaf-sec-title"><i class="fa fa-calendar-week"></i> Hari Aktif
                            <span style="margin-left:auto;text-transform:none;letter-spacing:0">
                                <button type="button" class="aaf-quick" onclick="aafDays('edit', 'all')">Semua</button>
                                <button type="button" class="aaf-quick" onclick="aafDays('edit', 'weekdays')">Senin-Jumat</button>
                            </span>
                        </div>
                        <div class="aaf-days">
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Senin" class="input-edit-day"><span>Senin</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Selasa" class="input-edit-day"><span>Selasa</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Rabu" class="input-edit-day"><span>Rabu</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Kamis" class="input-edit-day"><span>Kamis</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Jumat" class="input-edit-day"><span>Jumat</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Sabtu" class="input-edit-day"><span>Sabtu</span></label>
                        <label class="aaf-day"><input type="checkbox" name="active_days[]" value="Minggu" class="input-edit-day"><span>Minggu</span></label>
                        </div>
                        <div class="form-help text-danger err err-active_days"></div>
                    </div>

                    <div class="aaf-sec">
                        <label class="aaf-switch">
                            <span><b>Aktifkan aturan</b><small>Aturan nonaktif tidak dijalankan saat presensi otomatis.</small></span>
                            <input id="input-edit-is_active" name="is_active" type="checkbox" value="1">
                            <span class="aaf-switch-track"></span>
                        </label>
                        <div class="form-help text-danger err err-is_active"></div>
                    </div>
                </div>

                          <div>
                              @include($viewDir.'_aaf-student-picker', ['prefix' => 'edit'])
                          </div>
                      </div>

                      <div class="aaf-foot">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24">Batal</button>
                          <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning" style="min-width:7rem"><i class="fa fa-save mr-2"></i> Update</button>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>
<script>
  $(document).ready(function(){
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    window.aafEdit = AAFPicker('edit');

    $('#form-edit').on('submit',function(e){
        $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('.err').text('');
        e.preventDefault();
        aafEdit.sync(); // student_ids[] dari semua siswa terpilih
        var id = $(this).attr('data-tw-id');
        $.ajax({
            type: 'POST',
            data:  new FormData(this),
            processData: false,
            contentType: false,
            cache: false,
            url: '{{ route($route) }}/'+id+'/update',
            success: function (response) {
                if (response.status == true) {
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-edit-cancel').click();
                } else {
                    $.each(response.errors ?? {}, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                }
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').html('<i class="fa fa-save mr-2"></i> Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors ?? {}, function(key, value) {
                    $('.err-'+key.split('.')[0]).text(value[0]);
                })
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').html('<i class="fa fa-save mr-2"></i> Update');
            },
        })
    })
  })

  // Pintasan hari aktif: semua hari / Senin-Jumat
  window.aafDays = window.aafDays || function (prefix, mode) {
    var weekdays = ['Senin','Selasa','Rabu','Kamis','Jumat'];
    $('.input-' + prefix + '-day').each(function () {
      $(this).prop('checked', mode === 'all' || weekdays.indexOf($(this).val()) !== -1);
    });
  };

  function editData(id){
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-edit')[0].reset();
    aafEdit.reset();
    $('.err').text('');

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route($route) }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $('#input-edit-name').val(response.name);
            $('#input-edit-description').val(response.description);
            $('#input-edit-start_date').val(response.start_date || '');
            $('#input-edit-end_date').val(response.end_date || '');
            $('input[name=status]', '#form-edit').filter('[value="' + (response.status || 'Hadir') + '"]').prop('checked', true);

            // Hari aktif: kosong/tidak ada = semua hari (grup lama)
            var days = (response.active_days && response.active_days.length)
                ? response.active_days
                : ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
            $('.input-edit-day').each(function () {
                $(this).prop('checked', days.indexOf($(this).val()) !== -1);
            });
            $('#input-edit-is_active').prop('checked', !!response.is_active);

            // Siswa tersimpan: jadi pilihan awal pada tabel checklist (tab Terpilih)
            aafEdit.setSelected(response.students || []);

            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').html('<i class="fa fa-save mr-2"></i> Update');
        },
    })
  }
</script>
<!-- END: edit Modal -->