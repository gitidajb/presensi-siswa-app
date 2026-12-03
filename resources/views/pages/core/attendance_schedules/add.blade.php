<!-- BEGIN: add Confirmation Modal -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                          Buat Jadwal Absensi
                      </h2>
                  </div>

                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                          
                          {{-- Pilih Tipe Jadwal --}}

                          @php
                              $hari = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                          @endphp
                          
                          @foreach ($hari as $item)
                          <div class="grid grid-cols-12 gap-3 mt-2">
                              <div class="col-span-2 flex items-center justify-end font-medium">
                                  {{ strtoupper($item) }}
                              </div>
                              <div class="col-span-3">
                                  <label for="input-add-start_time_{{ $item }}" class="form-label">Jam Mulai</label>
                                  <input id="input-add-start_time_{{ $item }}" name="start_time_{{ $item }}" type="time" class="form-control" placeholder="Jam Mulai">
                                  <div class="form-help text-danger err err-start_time_{{ $item }}"></div>
                              </div>
                              <div class="col-span-3">
                                  <label for="input-add-end_time_{{ $item }}" class="form-label">Jam Selesai</label>
                                  <input id="input-add-end_time_{{ $item }}" name="end_time_{{ $item }}" type="time" class="form-control" placeholder="Jam Selesai">
                                  <div class="form-help text-danger err err-end_time_{{ $item }}"></div>
                              </div>
                              <div class="col-span-2">
                                  <label for="input-add-is_active_{{ $item }}" class="form-label">Status</label>
                                  <select name="is_active_{{ $item }}" class="form-control" id="input-add-is_active_{{ $item }}">
                                      <option value="1">AKTIF</option>
                                      <option value="0">LIBUR</option>
                                  </select>
                                  <div class="form-help text-danger err err-is_active_{{ $item }}"></div>
                              </div>
                          </div>
                          @endforeach

                          <div class="mt-5 text-right">
                              <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                              <button type="submit" id="btn-add" class="btn btn-add btn-custom-warning w-24">Simpan</button>
                          </div>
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
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });
    
    $('#form-add').on('submit', function(e) {
        e.preventDefault();
        $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('.err').text('');

        $.ajax({
            type: 'POST',
            url: '{{ route($route) }}',
            data: new FormData(this),
            processData: false,
            contentType: false,
            cache: false,
            success: function (response) {
                if (response.status === true) {
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-add-cancel').click();
                } else {
                    $.each(response.errors || {}, function(key, value) {
                        $('.err-' + key).text(value[0]);
                    });
                }
                $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
            },
            error: function(err) {
                $.each(err.responseJSON?.errors || {}, function(key, value) {
                    $('.err-' + key).text(value[0]);
                });
                $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
            }
        });
    });
});
</script>
<!-- END: add Confirmation Modal -->
