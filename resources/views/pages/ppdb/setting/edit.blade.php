<!-- BEGIN: edit Confirmation Modal -->
    <div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="intro-y box">
                  <div id="input" class="p-5">
                      <div class="flex flex-col sm:flex-row items-center pb-5">
                          <h2 class="font-medium text-base mr-auto">
                            Edit {{ ucfirst(segments()) }}
                          </h2>
                      </div>
                      <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                          @csrf
                          <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12">
                            <label for="input-edit-key" class="form-label">Key <span class="text-danger">*</span></label>
                            <input id="input-edit-key" name="key" type="text" readonly class="form-control" placeholder="hero_title" autocomplete="off">
                            <div class="form-help text-slate-500">Key tidak dapat diubah.<span id="edit-key-hint"></span></div>
                            <div class="form-help text-danger err err-key"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-edit-value" class="form-label">Value</label>
                            <textarea id="input-edit-value" name="value" rows="4" class="form-control" placeholder="Isi teks atau link"></textarea>
                            <div class="form-help text-danger err err-value"></div>
                        </div>
                        <div class="col-span-12">
                            <div id="edit-preview" class="mb-2 hidden">
                                <img id="edit-preview-img" src="" alt="Foto saat ini" style="height:80px;border-radius:6px;object-fit:contain">
                            </div>
                            <label for="input-edit-file" class="form-label">Upload file (opsional)</label>
                            <input id="input-edit-file" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control">
                            <div class="form-help text-slate-500">Untuk foto atau brosur PDF (maks. 5 MB). Foto otomatis diperkecil dan dikompres. Jika diisi, file menggantikan Value (file lama dihapus).</div>
                            <div class="form-help text-danger err err-file"></div>
                        </div>
                          </div>

                          <div class="mt-4">
                              <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                              <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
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
                  $.each(err.responseJSON?.errors ?? {}, function(key, value) {
                      $('.err-'+key).text(value[0]);
                  })
                  $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
              },
          })
      })
    })

function editData(id){
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-edit')[0].reset();
    $('.err').text('');
    $('#edit-preview').addClass('hidden');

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
            $('#input-edit-key').val(response.key);
            $('#input-edit-value').val(response.value);
            if (response.is_image && response.value_url) {
                $('#edit-preview-img').attr('src', response.value_url);
                $('#edit-preview').removeClass('hidden');
            } else {
                $('#edit-preview').addClass('hidden');
            }
            var hints = @json($hints);
            $('#edit-key-hint').text(hints[response.key] ? ' ' + hints[response.key] : '');
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->