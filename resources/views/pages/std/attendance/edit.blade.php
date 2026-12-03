<!-- BEGIN: Edit Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
      <div class="modal-content">
          <div class="intro-y box">
              <div class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">Edit Presensi Siswa</h2>
                  </div>
                  {{-- Langkah 1: form edit --}}
                  <div id="edit-form-panel">
                  <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="grid grid-cols-12 gap-4">
                          <div class="col-span-12">
                              <label for="input-edit-student_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                              <select id="input-edit-student_id" name="student_id" class="form-control">
                                  <option value="">Pilih Siswa</option>
                                  @foreach($students as $o)
                                  <option value="{{ $o->id }}">{{ $o->name }}{{ $o->nisn ? ' - '.$o->nisn : '' }}{{ $o->current_class ? ' ('.$o->current_class->name.')' : '' }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-edit-student_id"></div>
                          </div>

                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-edit-date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                              <input id="input-edit-date" name="date" type="date" max="{{ $today }}" class="form-control">
                              <div class="form-help text-danger err err-edit-date"></div>
                          </div>
                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-edit-status" class="form-label">Status <span class="text-danger">*</span></label>
                              <select id="input-edit-status" name="status" class="form-control" onchange="attToggle('edit')">
                                  <option value="">Pilih Status</option>
                                  @foreach($statuses as $s)
                                  <option value="{{ $s }}">{{ $s }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-edit-status"></div>
                          </div>

                          <div id="edit-time-group" class="col-span-12 hidden">
                              <div class="grid grid-cols-12 gap-4">
                                  <div class="col-span-12 lg:col-span-6">
                                      <label for="input-edit-check_in" class="form-label">Jam Masuk <span class="text-danger">*</span></label>
                                      <input id="input-edit-check_in" name="check_in" type="time" class="form-control">
                                      <div class="form-help text-danger err err-edit-check_in"></div>
                                  </div>
                                  <div class="col-span-12 lg:col-span-6">
                                      <label for="input-edit-check_out" class="form-label">Jam Keluar</label>
                                      <input id="input-edit-check_out" name="check_out" type="time" class="form-control">
                                      <div class="form-help text-danger err err-edit-check_out"></div>
                                  </div>
                              </div>
                          </div>

                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-edit-academic_year_id" class="form-label">Tahun Ajaran</label>
                              <select id="input-edit-academic_year_id" name="academic_year_id" class="form-control">
                                  @foreach($academicYears as $o)
                                  <option value="{{ $o->id }}">{{ $o->name }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-edit-academic_year_id"></div>
                          </div>
                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-edit-semester_id" class="form-label">Semester</label>
                              <select id="input-edit-semester_id" name="semester_id" class="form-control">
                                  @foreach($semesters as $o)
                                  <option value="{{ $o->id }}">{{ $o->name }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-edit-semester_id"></div>
                          </div>

                          <div class="col-span-12">
                              <label for="input-edit-note" class="form-label">Keterangan <span id="edit-note-required" class="text-danger hidden">*</span></label>
                              <textarea id="input-edit-note" name="note" rows="2" class="form-control" maxlength="500"></textarea>
                              <div class="form-help text-danger err err-edit-note"></div>
                          </div>

                          <div id="edit-document-group" class="col-span-12 hidden">
                              <label for="input-edit-document" class="form-label">Dokumen (jpg/png/pdf, maks 2MB)</label>
                              <input id="input-edit-document" name="document" type="file" class="form-control" accept="image/*,application/pdf">
                              <div id="edit-document-current" class="text-sm mt-1"></div>
                              <div class="text-slate-500 text-sm mt-1">Kosongkan bila tidak ingin mengganti dokumen.</div>
                              <div class="form-help text-danger err err-edit-document"></div>
                          </div>
                      </div>

                      <div class="form-help text-danger err err-edit-general mt-3"></div>

                      <div class="mt-5">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning w-24">Update</button>
                      </div>
                  </form>
                  </div>

                  {{-- Langkah 2: hasil + peringatan SP (hanya tampil bila ada SP yang terdampak) --}}
                  <div id="edit-result-panel" class="hidden">
                      <div class="rounded border border-success p-3 mb-3 text-success">
                          Perubahan tersimpan. Poin absensi sudah dihitung ulang.
                      </div>

                      <div id="edit-sp-current" class="hidden rounded p-3 mb-3" style="background:#fffbeb;border:1px solid #f59e0b;color:#92400e">
                          <div class="font-medium mb-1"><i class="fa fa-exclamation-triangle mr-1"></i> Periksa surat peringatan (SP) <span class="edit-sp-name"></span></div>
                          <div class="text-sm mb-2">
                              Poin pelanggaran semester ini sekarang: <b class="edit-sp-points">0</b>.
                              Draf SP tidak dicabut otomatis; cabut secara manual bila surat tidak lagi sesuai dengan poin terbaru.
                          </div>
                          <div class="edit-sp-pending hidden text-sm mb-2" style="color:#1d4ed8"></div>
                          <div class="edit-sp-list"></div>
                      </div>

                      <div id="edit-sp-previous" class="hidden rounded p-3 mb-3" style="background:#fffbeb;border:1px solid #f59e0b;color:#92400e">
                          <div class="font-medium mb-1"><i class="fa fa-exclamation-triangle mr-1"></i> Siswa / periode sebelum diubah: periksa juga SP <span class="edit-sp-name"></span></div>
                          <div class="text-sm mb-2">
                              Absensi ini dipindahkan dari siswa / periode tersebut, sehingga poinnya ikut berkurang. Poin pelanggaran semester itu sekarang: <b class="edit-sp-points">0</b>.
                          </div>
                          <div class="edit-sp-pending hidden text-sm mb-2" style="color:#1d4ed8"></div>
                          <div class="edit-sp-list"></div>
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
  $(document).ready(function() {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    $('#input-edit-student_id').select2({ placeholder: 'Pilih Siswa', allowClear: true, width: '100%' });

    $('#form-edit').on('submit', function(e) {
      e.preventDefault();
      $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route("std.attendance.update", ":id") }}'.replace(':id', id),
        success: function(response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload(null, false);
            // Ada SP yang perlu diperiksa -> tampilkan ringkasan; bila tidak, modal ditutup seperti biasa
            if (!editSpShowResult(response.sp, response.sp_previous)) {
              $('#btn-edit-cancel').click();
            }
          } else {
            $('.err-edit-general').text(response.message || 'Gagal menyimpan perubahan.');
          }
          $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
        error: function(err) {
          attShowErrors('edit', err);
          $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
      });
    });
  });

  function editSpEsc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function editSpRow(l, points) {
    if (l.status === 'revoked') {
      return '<div class="py-2 border-t" style="border-color:#fcd34d">' +
        '<div class="text-sm"><b style="text-decoration:line-through;opacity:.7">' + editSpEsc(l.name) + '</b> <span class="text-xs">(Dicabut' + (l.letter_number ? ', ' + editSpEsc(l.letter_number) : '') + ')</span></div>' +
        '<div class="text-xs mt-1" style="color:#b91c1c"><b>Alasan:</b> ' + (l.revoked_note ? editSpEsc(l.revoked_note) : '<i>tidak dicatat</i>') + (l.revoked_at ? ' &bull; ' + editSpEsc(l.revoked_at) : '') + '</div></div>';
    }
    var below = points < l.point;
    var hint = l.point > 0
      ? (below
          ? '<span style="color:#b91c1c">poin sekarang di bawah syarat (' + l.point + ')</span>'
          : '<span style="color:#047857">poin sekarang masih memenuhi syarat (' + l.point + ')</span>')
      : '';
    var action = l.can_revoke
      ? '<button type="button" class="btn btn-danger btn-sm edit-sp-revoke" data-id="' + l.id + '">Cabut</button>'
      : '<span class="text-xs">sudah terbit, tidak bisa dicabut di sini</span>';
    return '<div class="flex items-center justify-between gap-3 py-2 border-t" style="border-color:#fcd34d">' +
      '<div class="text-sm"><b>' + editSpEsc(l.name) + '</b> <span class="text-xs">(' + editSpEsc(l.status_label) + (l.letter_number ? ', ' + editSpEsc(l.letter_number) : '') + ')</span><br>' + hint + '</div>' +
      '<div class="edit-sp-act">' + action + '</div></div>';
  }

  // Isi satu kotak peringatan. Mengembalikan true bila kotak ditampilkan (ada surat atau SP yang belum dibuat).
  function editSpFill($box, sp) {
    var hasLetters = sp && sp.letters && sp.letters.length;
    var hasPending = sp && sp.pending_rule;
    if (!hasLetters && !hasPending) {
      $box.addClass('hidden');
      return false;
    }
    $box.find('.edit-sp-name').text(sp.student_name ? '(' + sp.student_name + ')' : '');
    $box.find('.edit-sp-points').text(sp.violation_points);
    $box.find('.edit-sp-list').html(hasLetters
      ? sp.letters.map(function (l) { return editSpRow(l, sp.violation_points); }).join('')
      : '');
    var $pending = $box.find('.edit-sp-pending');
    if (hasPending) {
      $pending.html('Poin sekarang sudah mencapai <b>' + editSpEsc(sp.pending_rule.name) + '</b> (' + sp.pending_rule.point +
        ' poin) tetapi draf suratnya belum dibuat. Draf dibuat otomatis oleh job terjadwal (sekali per hari setelah absen keluar ditutup).').removeClass('hidden');
    } else {
      $pending.addClass('hidden').empty();
    }
    $box.removeClass('hidden');
    return true;
  }

  // Tampilkan panel hasil bila ada SP yang terdampak (siswa/periode baru maupun lama). Return true bila ditampilkan.
  function editSpShowResult(sp, spPrevious) {
    var a = editSpFill($('#edit-sp-current'), sp);
    var b = editSpFill($('#edit-sp-previous'), spPrevious);
    if (!a && !b) return false;
    $('#edit-form-panel').addClass('hidden');
    $('#edit-result-panel').removeClass('hidden');
    return true;
  }

  // Pencabutan manual draf SP (belum terbit)
  $(document).on('click', '#edit-confirmation-modal .edit-sp-revoke', function () {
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
            $btn.closest('.edit-sp-act').html('<span class="text-xs" style="color:#047857">Dicabut</span>');
            $row.after('<div class="text-xs pb-2" style="color:#b91c1c"><b>Alasan:</b> ' + editSpEsc((result.value || '').trim()) + '</div>');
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

  function editData(id) {
    // selalu mulai dari panel form (panel hasil SP disembunyikan)
    $('#edit-form-panel').removeClass('hidden');
    $('#edit-result-panel').addClass('hidden');
    $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-edit')[0].reset();
    $('#input-edit-student_id').val('').trigger('change');
    $('#edit-document-current').empty();
    $('.err').text('');

    $.ajax({
      type: 'GET',
      dataType: 'json',
      headers: { 'Accept': 'application/json' },
      url: '{{ route("std.attendance.edit", ":id") }}'.replace(':id', id),
      success: function(r) {
        $('#form-edit').attr('data-tw-id', r.id);
        $('[name=_token]').val('{{ csrf_token() }}');

        // siswa nonaktif/lulus tidak ada di daftar pilihan: tambahkan agar tetap tampil
        if (r.student_id && $('#input-edit-student_id option[value="' + r.student_id + '"]').length === 0) {
          $('#input-edit-student_id').append(new Option(r.student_name || ('Siswa #' + r.student_id), r.student_id));
        }
        $('#input-edit-student_id').val(r.student_id).trigger('change');

        $('#input-edit-date').val(r.date);
        $('#input-edit-status').val(r.status);
        $('#input-edit-check_in').val(r.check_in || '');
        $('#input-edit-check_out').val(r.check_out || '');
        $('#input-edit-note').val(r.note || '');
        if (r.academic_year_id) $('#input-edit-academic_year_id').val(r.academic_year_id);
        if (r.semester_id) $('#input-edit-semester_id').val(r.semester_id);

        attToggle('edit');
        // attToggle mengosongkan jam bila status tanpa jam; isi ulang hanya untuk Hadir/Lambat
        if (r.status === 'Hadir' || r.status === 'Lambat' || r.status === 'Toleransi') {
          $('#input-edit-check_in').val(r.check_in || '');
          $('#input-edit-check_out').val(r.check_out || '');
        }
        if (r.document_url) {
          $('#edit-document-current').html('Dokumen saat ini: <a target="_blank" href="' + r.document_url + '"><i class="fa fa-link"></i> lihat dokumen</a>');
        }
        $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
      },
      error: function(err) {
        $('.err-edit-general').text((err.responseJSON && err.responseJSON.message) || 'Data tidak ditemukan.');
        $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
      },
    });
  }
</script>
<!-- END: Edit Modal -->