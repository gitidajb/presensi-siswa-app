<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah {{ ucfirst(segments()) }}
                      </h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-achievement_severity_id" class="form-label">Tingkat Prestasi <span class="text-danger">*</span></label>
                            <select id="input-add-achievement_severity_id" name="achievement_severity_id" class="form-control">
                                <option value="">Pilih Tingkat Prestasi</option>
                                @foreach($severities as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-achievement_severity_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-code" class="form-label">Kode <span class="text-danger">*</span></label>
                            <input id="input-add-code" name="code" type="text" class="form-control">
                            <div class="form-help text-danger err err-code"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-name" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input id="input-add-name" name="name" type="text" class="form-control">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-point" class="form-label">Poin <span class="text-danger">*</span></label>
                            <input id="input-add-point" name="point" type="number" class="form-control" value="0" min="0">
                            <div class="form-help text-danger err err-point"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-description" class="form-label">Deskripsi</label>
                            <textarea id="input-add-description" name="description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>
                        <div class="col-span-12">
                            <label class="flex items-center"><input id="input-add-is_active" name="is_active" type="checkbox" value="1" class="form-check-input mr-2" checked> Aktif</label>
                            <div class="form-help text-danger err err-is_active"></div>
                        </div>
                        </div>

                        <div class="mt-4">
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
          $.each(err.responseJSON?.errors ?? {}, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })
  })

  function add(){
    $('#form-add')[0].reset();
    $('.err').text('');
  }
</script>
