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

                        <div class="form-help text-danger err err-general mb-3"></div>

                        <div>
                            <label for="input-add-code" class="form-label">Kode Asrama</label>
                            <input id="input-add-code" name="code" type="text" class="form-control" placeholder="Contoh: AST-PA">
                            <div class="form-help text-danger err err-code"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-name" class="form-label">Nama Asrama</label>
                            <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Nama Asrama">
                            <div class="form-help text-danger err err-name"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-type" class="form-label">Jenis</label>
                            <select id="input-add-type" name="type" class="form-control">
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" @selected($type === 'Campur')>{{ $type }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-type"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-capacity" class="form-label">Kapasitas</label>
                            <input id="input-add-capacity" name="capacity" type="number" min="1" class="form-control" placeholder="Kosongkan bila tanpa batas">
                            <div class="form-help text-danger err err-capacity"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-supervisor_name" class="form-label">Pembina Asrama</label>
                            <input id="input-add-supervisor_name" name="supervisor_name" type="text" class="form-control" placeholder="Nama pembina / musyrif">
                            <div class="form-help text-danger err err-supervisor_name"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-location" class="form-label">Lokasi</label>
                            <input id="input-add-location" name="location" type="text" class="form-control" placeholder="Contoh: Gedung A lantai 2">
                            <div class="form-help text-danger err err-location"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-description" class="form-label">Deskripsi</label>
                            <textarea id="input-add-description" name="description" rows="2" class="form-control" placeholder="Deskripsi"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>

                        <div class="mt-3">
                            <label class="flex items-center"><input id="input-add-is_active" name="is_active" type="checkbox" value="1" class="form-check-input mr-2" checked> Aktif</label>
                            <div class="form-help text-danger err err-is_active"></div>
                        </div>

                        <div class="mt-3">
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
      var id = $(this).attr('data-tw-id');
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
            $.each(response.errors, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          var json = err.responseJSON || {};
          $.each(json.errors || {}, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          if (!json.errors && json.message) { $('#form-add .err-general').text(json.message); }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

  })

  function add(){
    $('#form-add')[0].reset();
    $('#form-add .err').text('');
  }
</script>