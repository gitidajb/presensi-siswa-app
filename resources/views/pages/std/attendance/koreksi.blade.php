@if (\App\Support\Rbac::can('edit'))
<!-- BEGIN: Modal Koreksi Presensi (summary detail) -->
<div id="koreksi-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="intro-y box">
        <div class="p-5">
          <div class="flex flex-col sm:flex-row items-center pb-5">
            <h2 class="font-medium text-base mr-auto">Koreksi Presensi Siswa</h2>
          </div>

          {{-- Langkah 1: form koreksi --}}
          <div id="koreksi-form-panel">
            <form action="" id="form-koreksi" data-tw-id="" enctype="multipart/form-data" method="post">
              @csrf
              <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12">
                  <label for="input-koreksi-student_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                  <select id="input-koreksi-student_id" name="student_id" class="form-control">
                    <option value="">Pilih Siswa</option>
                    @foreach($students as $o)
                    <option value="{{ $o->id }}">{{ $o->name }}{{ $o->nisn ? ' - '.$o->nisn : '' }}{{ $o->current_class ? ' ('.$o->current_class->name.')' : '' }}</option>
                    @endforeach
                  </select>
                  <div class="form-help text-danger err err-koreksi-student_id"></div>
                </div>

                <div class="col-span-12 lg:col-span-6">
                  <label for="input-koreksi-date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                  <input id="input-koreksi-date" name="date" type="date" max="{{ $today }}" class="form-control">
                  <div class="form-help text-danger err err-koreksi-date"></div>
                </div>
                <div class="col-span-12 lg:col-span-6">
                  <label for="input-koreksi-status" class="form-label">Status <span class="text-danger">*</span></label>
                  <select id="input-koreksi-status" name="status" class="form-control" onchange="koreksiToggle()">
                    <option value="">Pilih Status</option>
                    @foreach($statuses as $s)
                    <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                  </select>
                  <div class="form-help text-danger err err-koreksi-status"></div>
                </div>

                <div id="koreksi-time-group" class="col-span-12 hidden">
                  <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 lg:col-span-6">
                      <label for="input-koreksi-check_in" class="form-label">Jam Masuk <span class="text-danger">*</span></label>
                      <input id="input-koreksi-check_in" name="check_in" type="time" class="form-control">
                      <div class="form-help text-danger err err-koreksi-check_in"></div>
                    </div>
                    <div class="col-span-12 lg:col-span-6">
                      <label for="input-koreksi-check_out" class="form-label">Jam Keluar</label>
                      <input id="input-koreksi-check_out" name="check_out" type="time" class="form-control">
                      <div class="form-help text-danger err err-koreksi-check_out"></div>
                    </div>
                  </div>
                </div>

                <div class="col-span-12 lg:col-span-6">
                  <label for="input-koreksi-academic_year_id" class="form-label">Tahun Ajaran</label>
                  <select id="input-koreksi-academic_year_id" name="academic_year_id" class="form-control">
                    @foreach($academicYears as $o)
                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                  </select>
                  <div class="form-help text-danger err err-koreksi-academic_year_id"></div>
                </div>
                <div class="col-span-12 lg:col-span-6">
                  <label for="input-koreksi-semester_id" class="form-label">Semester</label>
                  <select id="input-koreksi-semester_id" name="semester_id" class="form-control">
                    @foreach($semesters as $o)
                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                  </select>
                  <div class="form-help text-danger err err-koreksi-semester_id"></div>
                </div>

                <div class="col-span-12">
                  <label for="input-koreksi-note" class="form-label">Keterangan <span id="koreksi-note-required" class="text-danger hidden">*</span></label>
                  <textarea id="input-koreksi-note" name="note" rows="2" class="form-control" maxlength="500"></textarea>
                  <div class="form-help text-danger err err-koreksi-note"></div>
                </div>

                <div id="koreksi-document-group" class="col-span-12 hidden">
                  <label for="input-koreksi-document" class="form-label">Dokumen (jpg/png/pdf, maks 2MB)</label>
                  <input id="input-koreksi-document" name="document" type="file" class="form-control" accept="image/*,application/pdf">
                  <div id="koreksi-document-current" class="text-sm mt-1"></div>
                  <div class="text-slate-500 text-sm mt-1">Kosongkan bila tidak ingin mengganti dokumen.</div>
                  <div class="form-help text-danger err err-koreksi-document"></div>
                </div>

                <div class="col-span-12">
                  <label for="input-koreksi-correction_reason" class="form-label">Alasan Koreksi <span class="text-slate-400 text-xs">(opsional)</span></label>
                  <input id="input-koreksi-correction_reason" name="correction_reason" type="text" maxlength="200" class="form-control" placeholder="Mis. scanner error, salah input jam">
                  <div class="text-slate-500 text-sm mt-1">Bila diisi, ditambahkan ke keterangan sebagai "Koreksi: ...".</div>
                  <div class="form-help text-danger err err-koreksi-correction_reason"></div>
                </div>
              </div>

              <div class="form-help text-danger err err-koreksi-general mt-3"></div>

              <div class="mt-5">
                <button type="button" data-tw-dismiss="modal" id="btn-koreksi-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                <button type="submit" id="btn-koreksi" class="btn btn-custom-warning w-32">Simpan Koreksi</button>
              </div>
            </form>
          </div>

          {{-- Langkah 2: hasil + peringatan SP --}}
          <div id="koreksi-result-panel" class="hidden">
            <div class="rounded border border-success p-3 mb-3 text-success">
              Koreksi tersimpan. Poin absensi sudah dihitung ulang.
            </div>

            <div id="koreksi-sp-warning" class="hidden rounded p-3 mb-3" style="background:#fffbeb;border:1px solid #f59e0b;color:#92400e">
              <div class="font-medium mb-1"><i class="fa fa-exclamation-triangle mr-1"></i> Periksa surat peringatan (SP) siswa ini</div>
              <div class="text-sm mb-2">
                Poin pelanggaran semester ini sekarang: <b id="koreksi-sp-points">0</b>.
                Draf SP tidak dicabut otomatis; cabut secara manual bila surat tidak lagi sesuai dengan poin terbaru.
              </div>
              <div id="koreksi-sp-list"></div>
            </div>

            <div class="mt-4 text-right">
              <button type="button" data-tw-dismiss="modal" class="btn btn-primary w-24">Tutup</button>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
  function koreksiToggle() {
    var status  = $('#input-koreksi-status').val();
    var hasTime = (status === 'Hadir' || status === 'Lambat' || status === 'Toleransi');
    var hasDoc  = (status === 'Izin' || status === 'Sakit');
    $('#koreksi-time-group').toggleClass('hidden', !hasTime);
    $('#koreksi-document-group').toggleClass('hidden', !hasDoc);
    $('#koreksi-note-required').toggleClass('hidden', !hasDoc);
    if (!hasTime) { $('#input-koreksi-check_in, #input-koreksi-check_out').val(''); }
    if (!hasDoc)  { $('#input-koreksi-document').val(''); }
  }

  function koreksiShowErrors(err) {
    var json = err.responseJSON || {};
    if (json.errors) {
      $.each(json.errors, function (key, value) { $('.err-koreksi-' + key).text(value[0]); });
    } else {
      $('.err-koreksi-general').text(json.message || 'Terjadi kesalahan pada server.');
    }
  }

  function koreksiEsc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function koreksiSpRow(l, points) {
    if (l.status === 'revoked') {
      return '<div class="py-2 border-t" data-letter="' + l.id + '" style="border-color:#fcd34d">' +
        '<div class="text-sm"><b style="text-decoration:line-through;opacity:.7">' + koreksiEsc(l.name) + '</b> <span class="text-xs">(Dicabut' + (l.letter_number ? ', ' + koreksiEsc(l.letter_number) : '') + ')</span></div>' +
        '<div class="text-xs mt-1" style="color:#b91c1c"><b>Alasan:</b> ' + (l.revoked_note ? koreksiEsc(l.revoked_note) : '<i>tidak dicatat</i>') + (l.revoked_at ? ' &bull; ' + koreksiEsc(l.revoked_at) : '') + '</div></div>';
    }
    var below = points < l.point;
    var hint = l.point > 0
      ? (below
          ? '<span style="color:#b91c1c">poin sekarang di bawah syarat (' + l.point + ')</span>'
          : '<span style="color:#047857">poin sekarang masih memenuhi syarat (' + l.point + ')</span>')
      : '';
    var action = l.can_revoke
      ? '<button type="button" class="btn btn-danger btn-sm koreksi-revoke" data-id="' + l.id + '">Cabut</button>'
      : '<span class="text-xs">sudah terbit, tidak bisa dicabut di sini</span>';
    return '<div class="flex items-center justify-between gap-3 py-2 border-t" data-letter="' + l.id + '" style="border-color:#fcd34d">' +
      '<div class="text-sm"><b>' + koreksiEsc(l.name) + '</b> <span class="text-xs">(' + koreksiEsc(l.status_label) + (l.letter_number ? ', ' + koreksiEsc(l.letter_number) : '') + ')</span><br>' + hint + '</div>' +
      '<div class="koreksi-act">' + action + '</div></div>';
  }

  function koreksiShowResult(sp) {
    $('#koreksi-form-panel').addClass('hidden');
    $('#koreksi-result-panel').removeClass('hidden');
    if (sp && sp.letters && sp.letters.length) {
      $('#koreksi-sp-points').text(sp.violation_points);
      $('#koreksi-sp-list').html(sp.letters.map(function (l) { return koreksiSpRow(l, sp.violation_points); }).join(''));
      $('#koreksi-sp-warning').removeClass('hidden');
    } else {
      $('#koreksi-sp-warning').addClass('hidden');
    }
  }

  $(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    if ($.fn.select2) {
      $('#input-koreksi-student_id').select2({ placeholder: 'Pilih Siswa', allowClear: true, width: '100%', dropdownParent: $('#koreksi-confirmation-modal') });
    }

    $('#form-koreksi').on('submit', function (e) {
      e.preventDefault();
      var $btn = $('#btn-koreksi').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route("summary.koreksi", ":id") }}'.replace(':id', id),
        success: function (response) {
          if (response.status == true) {
            if ($.fn.DataTable.isDataTable('#datatable')) { $('#datatable').DataTable().ajax.reload(null, false); }
            koreksiShowResult(response.sp);
          } else {
            $('.err-koreksi-general').text(response.message || 'Gagal menyimpan koreksi.');
          }
          $btn.removeClass('btn-light').addClass('btn-custom-warning').text('Simpan Koreksi');
        },
        error: function (err) {
          koreksiShowErrors(err);
          $btn.removeClass('btn-light').addClass('btn-custom-warning').text('Simpan Koreksi');
        }
      });
    });

    // Pencabutan manual draf SP
    $(document).on('click', '#koreksi-confirmation-modal .koreksi-revoke', function () {
      var $btn = $(this), letterId = $btn.data('id');
      Swal.fire({
        title: 'Cabut draf SP?',
        text: 'Draf ini akan dicabut (status Dicabut). Bila poin siswa masih memenuhi syarat SP ini, job otomatis dapat membuat draf pengganti.',
        input: 'textarea',
        inputLabel: 'Alasan dicabut',
        inputPlaceholder: 'Mis. poin sudah tidak memenuhi syarat setelah koreksi absensi',
        inputAttributes: { maxlength: 500 },
        inputValidator: function (v) {
          if (!v || v.trim().length < 3) { return 'Alasan pencabutan wajib diisi (minimal 3 karakter).'; }
        },
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Cabut!',
        cancelButtonText: 'Batal'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        $btn.prop('disabled', true);
        $.ajax({
          type: 'POST',
          data: { note: (result.value || '').trim() },
          url: '{{ route("summary.sp-letters.revoke", ":id") }}'.replace(':id', letterId),
          success: function (res) {
            if (res.status) {
              var $row = $btn.closest('.flex');
              $btn.closest('.koreksi-act').html('<span class="text-xs" style="color:#047857">Dicabut</span>');
              $row.after('<div class="text-xs pb-2" style="color:#b91c1c"><b>Alasan:</b> ' + koreksiEsc((result.value || '').trim()) + '</div>');
            } else {
              $btn.prop('disabled', false);
              Swal.fire('Gagal', res.message, 'error');
            }
          },
          error: function (xhr) {
            $btn.prop('disabled', false);
            var j = xhr.responseJSON || {};
            Swal.fire('Gagal', (j.errors && j.errors.note && j.errors.note[0]) || j.message || 'Terjadi kesalahan.', 'error');
          }
        });
      });
    });
  });

  function koreksiData(id) {
    $('#koreksi-form-panel').removeClass('hidden');
    $('#koreksi-result-panel').addClass('hidden');
    $('#btn-koreksi').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-koreksi')[0].reset();
    $('#input-koreksi-student_id').val('').trigger('change');
    $('#koreksi-document-current').empty();
    $('.err').text('');

    $.ajax({
      type: 'GET',
      dataType: 'json',
      headers: { 'Accept': 'application/json' },
      url: '{{ route("std.attendance.edit", ":id") }}'.replace(':id', id),
      success: function (r) {
        $('#form-koreksi').attr('data-tw-id', r.id);
        $('#form-koreksi [name=_token]').val('{{ csrf_token() }}');

        // siswa nonaktif/lulus tidak ada di daftar pilihan: tambahkan agar tetap tampil
        if (r.student_id && $('#input-koreksi-student_id option[value="' + r.student_id + '"]').length === 0) {
          $('#input-koreksi-student_id').append(new Option(r.student_name || ('Siswa #' + r.student_id), r.student_id));
        }
        $('#input-koreksi-student_id').val(r.student_id).trigger('change');

        $('#input-koreksi-date').val(r.date);
        $('#input-koreksi-status').val(r.status);
        $('#input-koreksi-note').val(r.note || '');
        if (r.academic_year_id) $('#input-koreksi-academic_year_id').val(r.academic_year_id);
        if (r.semester_id) $('#input-koreksi-semester_id').val(r.semester_id);

        koreksiToggle();
        // koreksiToggle mengosongkan jam bila status tanpa jam; isi ulang hanya untuk Hadir/Lambat/Toleransi
        if (r.status === 'Hadir' || r.status === 'Lambat' || r.status === 'Toleransi') {
          $('#input-koreksi-check_in').val(r.check_in || '');
          $('#input-koreksi-check_out').val(r.check_out || '');
        }
        if (r.document_url) {
          $('#koreksi-document-current').html('Dokumen saat ini: <a target="_blank" href="' + r.document_url + '"><i class="fa fa-link"></i> lihat dokumen</a>');
        }
        $('#btn-koreksi').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan Koreksi');
      },
      error: function (err) {
        $('.err-koreksi-general').text((err.responseJSON && err.responseJSON.message) || 'Data tidak ditemukan.');
        $('#btn-koreksi').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan Koreksi');
      }
    });
  }
</script>
<!-- END: Modal Koreksi Presensi -->
@endif