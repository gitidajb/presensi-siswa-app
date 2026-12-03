<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah {{ $title }}
                      </h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        <div>
                            <label for="input-add-name" class="form-label">Nama Kegiatan</label>
                            <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Libur Semester Ganjil">
                            <div class="form-help text-danger err err-name"></div>
                        </div>

                        <div class="grid grid-cols-12 gap-3 mt-3">
                            <div class="col-span-12 sm:col-span-6">
                                <label for="input-add-start_date" class="form-label">Tanggal Mulai</label>
                                <input id="input-add-start_date" name="start_date" type="date" class="form-control">
                                <div class="form-help text-danger err err-start_date"></div>
                            </div>
                            <div class="col-span-12 sm:col-span-6">
                                <label for="input-add-end_date" class="form-label">Tanggal Selesai</label>
                                <input id="input-add-end_date" name="end_date" type="date" class="form-control">
                                <div class="form-help text-danger err err-end_date"></div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-description" class="form-label">Keterangan</label>
                            <textarea id="input-add-description" name="description" rows="2" class="form-control" placeholder="Opsional"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>

                        <div class="mt-3">
                            <label class="flex items-center">
                                <input id="input-add-is_attendance_exempt" name="is_attendance_exempt" type="checkbox" value="1" class="form-check-input mr-2"> Tandai sebagai bebas absen
                            </label>
                            <div class="form-help text-slate-500">Siswa tidak akan tercatat Alpa pada tanggal ini.</div>
                            <div class="form-help text-danger err err-is_attendance_exempt"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-class_ids" class="form-label">Berlaku untuk Kelas</label>
                            <select id="input-add-class_ids" name="class_ids[]" class="form-control add-select2" multiple="multiple">
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-slate-500">Kosongkan untuk menerapkan ke semua kelas.</div>
                            <div class="form-help text-danger err err-class_ids"></div>
                        </div>

                        <div class="mt-5">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add" class="btn btn-add btn-custom-warning w-24"> Simpan </button>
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
      headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      }
    });

    $('.add-select2').select2({
      placeholder: "Semua kelas",
      allowClear: true
    });

    // Tanggal selesai otomatis mengikuti tanggal mulai bila masih kosong
    $('#input-add-start_date').on('change', function() {
      if (!$('#input-add-end_date').val()) {
        $('#input-add-end_date').val($(this).val());
      }
    });

    $('#form-add').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route($route) }}',
        success: function (response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
          } else {
            $.each(response.errors ?? {}, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors ?? {}, function(key, value) {
            // error array "class_ids.0" -> tampilkan di field class_ids
            $('.err-'+key.split('.')[0]).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

  })

  function add(){
    $('#form-add')[0].reset();
    $('.add-select2').val(null).trigger('change');
    $('.err').text('');
  }
</script>
