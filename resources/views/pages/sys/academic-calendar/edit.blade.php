<!-- BEGIN: edit Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Edit {{ $title }}
                      </h2>
                  </div>
                  <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                      @csrf
                      <div>
                          <label for="input-edit-name" class="form-label">Nama Kegiatan</label>
                          <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Libur Semester Ganjil">
                          <div class="form-help text-danger err err-name"></div>
                      </div>

                      <div class="grid grid-cols-12 gap-3 mt-3">
                          <div class="col-span-12 sm:col-span-6">
                              <label for="input-edit-start_date" class="form-label">Tanggal Mulai</label>
                              <input id="input-edit-start_date" name="start_date" type="date" class="form-control">
                              <div class="form-help text-danger err err-start_date"></div>
                          </div>
                          <div class="col-span-12 sm:col-span-6">
                              <label for="input-edit-end_date" class="form-label">Tanggal Selesai</label>
                              <input id="input-edit-end_date" name="end_date" type="date" class="form-control">
                              <div class="form-help text-danger err err-end_date"></div>
                          </div>
                      </div>

                      <div class="mt-3">
                          <label for="input-edit-description" class="form-label">Keterangan</label>
                          <textarea id="input-edit-description" name="description" rows="2" class="form-control" placeholder="Opsional"></textarea>
                          <div class="form-help text-danger err err-description"></div>
                      </div>

                      <div class="mt-3">
                          <label class="flex items-center">
                              <input id="input-edit-is_attendance_exempt" name="is_attendance_exempt" type="checkbox" value="1" class="form-check-input mr-2"> Tandai sebagai bebas absen
                          </label>
                          <div class="form-help text-slate-500">Siswa tidak akan tercatat Alpa pada tanggal ini.</div>
                          <div class="form-help text-danger err err-is_attendance_exempt"></div>
                      </div>

                      <div class="mt-3">
                          <label for="input-edit-class_ids" class="form-label">Berlaku untuk Kelas</label>
                          <select id="input-edit-class_ids" name="class_ids[]" class="form-control edit-select2" multiple="multiple">
                              @foreach($classes as $class)
                                  <option value="{{ $class->id }}">{{ $class->name }}</option>
                              @endforeach
                          </select>
                          <div class="form-help text-slate-500">Kosongkan untuk menerapkan ke semua kelas.</div>
                          <div class="form-help text-danger err err-class_ids"></div>
                      </div>

                      <div class="mt-5">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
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

    $('.edit-select2').select2({
        placeholder: "Semua kelas",
        allowClear: true
    });

    $('#form-edit').on('submit',function(e){
        $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('.err').text('');
        e.preventDefault();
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
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors ?? {}, function(key, value) {
                    $('.err-'+key.split('.')[0]).text(value[0]);
                })
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
        })
    })
  })

  function editData(id){
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-edit')[0].reset();
    $('.edit-select2').val(null).trigger('change');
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
            $('#input-edit-start_date').val(response.start_date);
            $('#input-edit-end_date').val(response.end_date);
            $('#input-edit-description').val(response.description);
            $('#input-edit-is_attendance_exempt').prop('checked', !!response.is_attendance_exempt);
            $('#input-edit-class_ids').val((response.class_ids || []).map(String)).trigger('change');
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
  }
</script>
<!-- END: edit Modal -->
