<div id="modal-add-medsos" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah Media Sosial
                      </h2>
                  </div>
                  <form action="" id="form-add-medsos" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-add-medsos-nama" class="form-label">Nama</label>
                          <input id="input-add-medsos-nama" name="nama" type="text" class="form-control" placeholder="Nama">
                          <div class="form-help text-danger err err-add-medsos-nama"></div>
                        </div>

                        <div>
                          <label for="input-add-medsos-link" class="form-label">Link</label>
                          <input id="input-add-medsos-link" name="link" type="text" class="form-control" placeholder="Link">
                          <div class="form-help text-danger err err-add-medsos-link"></div>
                        </div>

                        <div>
                          <label for="input-add-medsos-icon" class="form-label">Icon</label>
                          <input id="input-add-medsos-icon" name="icon" type="file" class="form-control">
                          <div class="err err-add-medsos-icon text-danger mt-2"></div>
                        </div>
      
                        <div class="form-check form-switch flex flex-col items-start mt-3">
                          <label for="input-add-medsos-is_publish" class="form-check-label ml-0 mb-2">Published</label>
                          <input id="input-add-medsos-is_publish" name="is_publish" class="form-check-input" type="checkbox">
                        </div>
                        
                        <div class="mt-3">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-medsos-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add-medsos" class="btn btn-add-medsos btn-custom-warning w-24"> Simpan </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="edit-medsos-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah Media Sosial
                      </h2>
                  </div>
                  <form action="" id="form-edit-medsos" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-edit-medsos-nama" class="form-label">Nama</label>
                          <input id="input-edit-medsos-nama" name="nama" type="text" class="form-control" placeholder="Nama">
                          <div class="form-help text-danger err err-edit-medsos-nama"></div>
                        </div>

                        <div>
                          <label for="input-edit-medsos-link" class="form-label">Link</label>
                          <input id="input-edit-medsos-link" name="link" type="text" class="form-control" placeholder="Link">
                          <div class="form-help text-danger err err-edit-medsos-link"></div>
                        </div>

                        <div>
                          <label for="input-edit-medsos-icon" class="form-label">Icon</label>
                          <input id="input-edit-medsos-icon" name="icon" type="file" class="form-control">
                          <div class="err err-edit-medsos-icon text-danger mt-2"></div>
                        </div>
      
                        <div class="form-check form-switch flex flex-col items-start mt-3">
                          <label for="input-edit-medsos-is_publish" class="form-check-label ml-0 mb-2">Published</label>
                          <input id="input-edit-medsos-is_publish" name="is_publish" value="on" class="form-check-input" type="checkbox">
                        </div>
                        
                        <div class="mt-3">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-medsos-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" data-tw-id="" id="btn-edit-medsos" class="btn btn-edit-medsos btn-custom-warning w-24"> Update </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="delete-medsos-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
      <div class="modal-content">
          <div class="modal-body p-0">
              <div class="p-5 text-center">
                  <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i> 
                  <div class="text-3xl mt-5">Apa kamu yakin?</div>
                  <div class="text-slate-500 mt-2">
                      Apakah Anda benar-benar ingin menghapus catatan ini? 
                      <br>
                      Proses ini tidak dapat dibatalkan.
                  </div>
                  <div class="err text-slate-500 text-danger"></div>
              </div>
              <div class="px-5 pb-8 text-center">
                  <button type="button" data-tw-dismiss="modal" id="btn-delete-medsos-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                  <button type="button" data-tw-id="" id="btn-delete-medsos" class="btn btn-danger w-24">Hapus </button>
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
    

    $('#form-add-medsos').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-medsos').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.social-media.store") }}',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableMedsos').DataTable().ajax.reload();
            $('#btn-add-medsos-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-medsos-'+key).text(value[0]);
            })
          }
          $('#btn-add-medsos').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-medsos-'+key).text(value[0]);
          })
          $('#btn-add-medsos').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })


    $('#form-edit-medsos').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-medsos').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.social-media") }}/'+id+'/update',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableMedsos').DataTable().ajax.reload();
            $('#btn-edit-medsos-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-medsos-'+key).text(value[0]);
            })
          }
          $('#btn-add-medsos').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-medsos-'+key).text(value[0]);
          })
          $('#btn-add-medsos').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })



    $('#btn-delete-medsos').click(function(e){
      $('.btn-delete-medsos').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      e.preventDefault();
      var id = $(this).attr('data-tw-id');
      $.ajax({
          type: 'DELETE',
          url: '{{ route("portal.display.social-media") }}/'+id+'/destroy',
          success: function (response) {
              $('#dataTableMedsos').DataTable().ajax.reload();
              $('.btn-delete-medsos').removeClass('btn-light').addClass('btn-danger').text('Delete');
              $('#btn-delete-medsos-cancel').click();
          },
          error : function(err){
              $('.err').text(err.responseJSON.message ?? err.responseJSON.error);
              setTimeout(() => {
                  $('.err').text('');
              }, 5000);
              $('.btn-delete-medsos').removeClass('btn-light').addClass('btn-danger').text('Delete');
          },
      })
  })


  })


function editDataMedsos(id){
    $('.btn-edit-medsos').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-edit-medsos')[0].reset();
    $('.err').text('');

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route("portal.display.social-media") }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit-medsos').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $("#input-edit-medsos-nama").val(response.nama)
            $("#input-edit-medsos-link").val(response.link)
            if (response.is_published) {
              $("#input-edit-medsos-is_publish").attr('checked', true);
            } else {
              $("#input-edit-medsos-is_publish").attr('checked', false);
            }

            $('.btn-edit-medsos').addClass('btn-custom-warning').removeClass('btn-light').text('Update');
        },
    })
}
</script>