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
                        <div class="col-span-12">
                            <label for="input-add-key" class="form-label">Key <span class="text-danger">*</span></label>
                            <input id="input-add-key" name="key" type="text" list="setting-key-list" class="form-control" placeholder="hero_title" autocomplete="off">
                            <datalist id="setting-key-list">
                                @foreach ($hints as $k => $h)
                                    <option value="{{ $k }}">{{ $h }}</option>
                                @endforeach
                            </datalist>
                            <div class="form-help text-slate-500">Huruf kecil, angka, dan garis bawah. Key bawaan: {{ implode(', ', array_keys($hints)) }}.</div>
                            <div class="form-help text-danger err err-key"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-value" class="form-label">Value</label>
                            <textarea id="input-add-value" name="value" rows="4" class="form-control" placeholder="Isi teks atau link"></textarea>
                            <div class="form-help text-danger err err-value"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-file" class="form-label">Upload file (opsional)</label>
                            <input id="input-add-file" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control">
                            <div class="form-help text-slate-500">Untuk foto atau brosur PDF (maks. 5 MB). Foto otomatis diperkecil dan dikompres. Jika diisi, file menggantikan Value.</div>
                            <div class="form-help text-danger err err-file"></div>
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