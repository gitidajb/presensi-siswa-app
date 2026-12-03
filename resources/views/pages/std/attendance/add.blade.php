<!-- BEGIN: Add Modal -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">Tambah Presensi Siswa (Input Manual)</h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="grid grid-cols-12 gap-4">
                          <div class="col-span-12">
                              <label for="input-add-student_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                              <select id="input-add-student_id" name="student_id" class="form-control">
                                  <option value="">Pilih Siswa</option>
                                  @foreach($students as $o)
                                  <option value="{{ $o->id }}">{{ $o->name }}{{ $o->nisn ? ' - '.$o->nisn : '' }}{{ $o->current_class ? ' ('.$o->current_class->name.')' : '' }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-add-student_id"></div>
                          </div>

                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-add-date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                              <input id="input-add-date" name="date" type="date" max="{{ $today }}" value="{{ $today }}" class="form-control">
                              <div class="form-help text-danger err err-add-date"></div>
                          </div>
                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-add-status" class="form-label">Status <span class="text-danger">*</span></label>
                              <select id="input-add-status" name="status" class="form-control" onchange="attToggle('add')">
                                  <option value="">Pilih Status</option>
                                  @foreach($statuses as $s)
                                  <option value="{{ $s }}">{{ $s }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-add-status"></div>
                          </div>

                          <div id="add-time-group" class="col-span-12 hidden">
                              <div class="grid grid-cols-12 gap-4">
                                  <div class="col-span-12 lg:col-span-6">
                                      <label for="input-add-check_in" class="form-label">Jam Masuk <span class="text-danger">*</span></label>
                                      <input id="input-add-check_in" name="check_in" type="time" class="form-control">
                                      <div class="form-help text-danger err err-add-check_in"></div>
                                  </div>
                                  <div class="col-span-12 lg:col-span-6">
                                      <label for="input-add-check_out" class="form-label">Jam Keluar</label>
                                      <input id="input-add-check_out" name="check_out" type="time" class="form-control">
                                      <div class="form-help text-danger err err-add-check_out"></div>
                                  </div>
                              </div>
                          </div>

                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-add-academic_year_id" class="form-label">Tahun Ajaran</label>
                              <select id="input-add-academic_year_id" name="academic_year_id" class="form-control">
                                  @foreach($academicYears as $o)
                                  <option value="{{ $o->id }}" @selected($o->id == $activeAcademicYearId)>{{ $o->name }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-add-academic_year_id"></div>
                          </div>
                          <div class="col-span-12 lg:col-span-6">
                              <label for="input-add-semester_id" class="form-label">Semester</label>
                              <select id="input-add-semester_id" name="semester_id" class="form-control">
                                  @foreach($semesters as $o)
                                  <option value="{{ $o->id }}" @selected($o->id == $activeSemesterId)>{{ $o->name }}</option>
                                  @endforeach
                              </select>
                              <div class="form-help text-danger err err-add-semester_id"></div>
                          </div>

                          <div class="col-span-12">
                              <label for="input-add-note" class="form-label">Keterangan <span id="add-note-required" class="text-danger hidden">*</span></label>
                              <textarea id="input-add-note" name="note" rows="2" class="form-control" maxlength="500"></textarea>
                              <div class="form-help text-danger err err-add-note"></div>
                          </div>

                          <div id="add-document-group" class="col-span-12 hidden">
                              <label for="input-add-document" class="form-label">Dokumen (jpg/png/pdf, maks 2MB)</label>
                              <input id="input-add-document" name="document" type="file" class="form-control" accept="image/*,application/pdf">
                              <div class="text-slate-500 text-sm mt-1">Foto surat izin, keterangan dokter, dll (opsional)</div>
                              <div class="form-help text-danger err err-add-document"></div>
                          </div>
                      </div>

                      <div class="form-help text-danger err err-add-general mt-3"></div>

                      <div class="mt-5">
                          <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-add" class="btn btn-add btn-custom-warning w-24">Simpan</button>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>

<script>
  $(document).ready(function() {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    // Siswa: dropdown dengan pencarian (nama / NISN)
    $('#input-add-student_id').select2({ placeholder: 'Pilih Siswa', allowClear: true, width: '100%' });

    $('#form-add').on('submit', function(e) {
      e.preventDefault();
      $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route("std.attendance.store") }}',
        success: function(response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload(null, false);
            $('#btn-add-cancel').click();
          } else {
            $('.err-add-general').text(response.message || 'Gagal menyimpan data.');
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error: function(err) {
          attShowErrors('add', err);
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      });
    });
  });

  function add() {
    $('#form-add')[0].reset();
    $('#input-add-student_id').val('').trigger('change'); // sinkronkan tampilan select2
    $('.err').text('');
    attToggle('add');
  }
</script>
<!-- END: Add Modal -->