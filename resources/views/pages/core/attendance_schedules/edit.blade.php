<!-- BEGIN: edit Confirmation Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Edit Jadwal Absensi
                      </h2>
                  </div>

                  <form action="" id="form-edit" data-tw-id="" method="post">
                      @csrf

                      {{-- Baris 1: Hari (read only) | Toleransi --}}
                      <div class="grid grid-cols-12 gap-3">
                          <div class="col-span-12 md:col-span-6">
                              <label for="input-edit-day_of_week" class="form-label">Hari</label>
                              <input id="input-edit-day_of_week" type="text" class="form-control font-medium" readonly disabled>
                          </div>
                          <div class="col-span-12 md:col-span-6 md:col-start-9">
                              <label for="input-edit-tolerance_time" class="form-label">Toleransi</label>
                              <input id="input-edit-tolerance_time" name="tolerance_time" type="time" class="form-control time-field">
                              <div class="form-help">Toleransi dalam hitungan menit.</div>
                              <div class="form-help text-danger err err-tolerance_time"></div>
                          </div>
                      </div>

                      {{-- Baris 2: Min Check In | Check In | Max Check In --}}
                      <div class="grid grid-cols-12 gap-3 mt-3">
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-min_check_in" class="form-label">Min Check In</label>
                              <input id="input-edit-min_check_in" name="min_check_in" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-min_check_in"></div>
                          </div>
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-start_time" class="form-label">Check In</label>
                              <input id="input-edit-start_time" name="start_time" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-start_time"></div>
                          </div>
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-max_check_in" class="form-label">Max Check In</label>
                              <input id="input-edit-max_check_in" name="max_check_in" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-max_check_in"></div>
                          </div>
                      </div>

                      {{-- Baris 3: Min Check Out | Check Out | Max Check Out --}}
                      <div class="grid grid-cols-12 gap-3 mt-3">
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-min_check_out" class="form-label">Min Check Out</label>
                              <input id="input-edit-min_check_out" name="min_check_out" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-min_check_out"></div>
                          </div>
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-end_time" class="form-label">Check Out</label>
                              <input id="input-edit-end_time" name="end_time" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-end_time"></div>
                          </div>
                          <div class="col-span-12 md:col-span-4">
                              <label for="input-edit-max_check_out" class="form-label">Max Check Out</label>
                              <input id="input-edit-max_check_out" name="max_check_out" type="time" class="form-control time-field">
                              <div class="form-help text-danger err err-max_check_out"></div>
                          </div>
                      </div>

                      {{-- Baris 4: Status --}}
                      <div class="grid grid-cols-12 gap-3 mt-3">
                          <div class="col-span-12 md:col-span-12">
                              <label for="input-edit-is_active" class="form-label">Status</label>
                              <select name="is_active" class="form-control" id="input-edit-is_active">
                                  <option value="1">AKTIF</option>
                                  <option value="0">LIBUR</option>
                              </select>
                              <div class="form-help text-danger err err-is_active"></div>
                          </div>
                      </div>

                      <div class="mt-5 text-right">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning w-24">Update</button>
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
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    // Libur: semua kolom jam dinonaktifkan (tidak dikirim, nilai lama tetap tersimpan)
    function toggleTimeFields() {
        var aktif = $('#input-edit-is_active').val() === '1';
        $('#form-edit .time-field').prop('disabled', !aktif);
    }
    $('#input-edit-is_active').on('change', toggleTimeFields);

    function resetButton() {
        $('#btn-edit').addClass('btn-custom-warning').prop('disabled', false).removeClass('btn-light').text('Update');
    }

    // Submit form update
    $('#form-edit').on('submit', function(e){
        e.preventDefault();
        $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').prop('disabled', true).text('Loading...');

        $('#form-edit .err').text('');
        let id = $(this).attr('data-tw-id');

        $.ajax({
            type: 'POST',
            url: '{{ route($route) }}/' + id + '/update',
            data: new FormData(this),
            processData: false,
            contentType: false,
            cache: false,
            success: function (response) {
                if (response.status) {
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-edit-cancel').click();
                } else {
                    Swal.fire('Gagal', response.message, 'error');
                }
            },
            error: function(err) {
                var json = err.responseJSON || {};
                if (json.errors) {
                    $.each(json.errors, function(key, value) {
                        $('#form-edit .err-' + key).text(value[0]);
                    });
                } else {
                    Swal.fire('Gagal', json.message || json.error || 'Terjadi kesalahan.', 'error');
                }
            },
            complete: resetButton
        });
    });
});

// Load data ke form edit
function editData(id){
    $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').prop('disabled', true).text('Loading...');
    $('#form-edit')[0].reset();
    $('#form-edit .err').text('');

    // "07:00:00" -> "07:00" (format input time)
    function hhmm(v) { return v ? String(v).substring(0, 5) : ''; }

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: { 'Accept': 'application/json' },
        url: '{{ route($route) }}/' + id + '/edit',
        success: function (response) {
            $('#form-edit').attr('data-tw-id', response.id);
            $('#input-edit-day_of_week').val((response.day_of_week || '').toUpperCase());
            $('#input-edit-tolerance_time').val(hhmm(response.tolerance_time));
            $('#input-edit-min_check_in').val(hhmm(response.min_check_in));
            $('#input-edit-start_time').val(hhmm(response.start_time));
            $('#input-edit-max_check_in').val(hhmm(response.max_check_in));
            $('#input-edit-min_check_out').val(hhmm(response.min_check_out));
            $('#input-edit-end_time').val(hhmm(response.end_time));
            $('#input-edit-max_check_out').val(hhmm(response.max_check_out));
            $('#input-edit-is_active').val(response.is_active ? '1' : '0').trigger('change');
        },
        error: function(err) {
            var json = err.responseJSON || {};
            Swal.fire('Gagal', json.message || json.error || 'Data tidak dapat dimuat.', 'error');
        },
        complete: function() {
            $('#btn-edit').addClass('btn-custom-warning').prop('disabled', false).removeClass('btn-light').text('Update');
        }
    });
}
</script>
<!-- END: edit Confirmation Modal -->