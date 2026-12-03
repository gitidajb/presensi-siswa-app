<div id="modal-add-cerita-alumni" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah Cerita Alumni
                      </h2>
                  </div>
                  <form action="" id="form-add-cerita-alumni" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-add-cerita-alumni-nama" class="form-label">Nama</label>
                          <input id="input-add-cerita-alumni-nama" name="nama" type="text" class="form-control" placeholder="Nama">
                          <div class="form-help text-danger err err-add-cerita-alumni-nama"></div>
                        </div>

                        <div>
                          <label for="input-add-cerita-alumni-tahun" class="form-label">Tahun</label>
                          <input id="input-add-cerita-alumni-tahun" name="tahun" type="number" class="form-control" placeholder="Tahun">
                          <div class="form-help text-danger err err-add-cerita-alumni-tahun"></div>
                        </div>

                        <div>
                          <label for="input-add-cerita-alumni-cerita" class="form-label">Cerita</label>
                          <textarea id="input-add-cerita-alumni-cerita" name="cerita" class="form-control" placeholder="Cerita"></textarea>
                          <div class="form-help text-danger err err-add-cerita-alumni-cerita"></div>
                        </div>

                        
                        <div class="mt-3">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cerita-alumni-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add-cerita-alumni" class="btn btn-add-cerita-alumni btn-custom-warning w-24"> Simpan </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="edit-cerita-alumni-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Edit Cerita Alumni
                      </h2>
                  </div>
                  <form action="" id="form-edit-cerita-alumni" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-edit-cerita-alumni-nama" class="form-label">Nama</label>
                          <input id="input-edit-cerita-alumni-nama" name="nama" type="text" class="form-control" placeholder="Nama">
                          <div class="form-help text-danger err err-edit-cerita-alumni-nama"></div>
                        </div>

                        <div>
                          <label for="input-edit-cerita-alumni-tahun" class="form-label">Tahun</label>
                          <input id="input-edit-cerita-alumni-tahun" name="tahun" type="number" class="form-control" placeholder="Tahun">
                          <div class="form-help text-danger err err-edit-cerita-alumni-tahun"></div>
                        </div>

                        <div>
                          <label for="input-edit-cerita-alumni-cerita" class="form-label">Cerita</label>
                          <textarea id="input-edit-cerita-alumni-cerita" name="cerita" class="form-control" placeholder="Cerita"></textarea>
                          <div class="form-help text-danger err err-edit-cerita-alumni-cerita"></div>
                        </div>

                        <div class="mt-3">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cerita-alumni-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" data-tw-id="" id="btn-edit-cerita-alumni" class="btn btn-edit-cerita-alumni btn-custom-warning w-24"> Update </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="delete-cerita-alumni-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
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
                  <button type="button" data-tw-dismiss="modal" id="btn-delete-cerita-alumni-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                  <button type="button" data-tw-id="" id="btn-delete-cerita-alumni" class="btn btn-danger w-24">Hapus </button>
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
    

    $('#form-add-cerita-alumni').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-cerita-alumni').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.alumni-story.store") }}',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableCeritaAlumni').DataTable().ajax.reload();
            $('#btn-add-cerita-alumni-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-cerita-alumni-'+key).text(value[0]);
            })
          }
          $('#btn-add-cerita-alumni').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-cerita-alumni-'+key).text(value[0]);
          })
          $('#btn-add-cerita-alumni').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })


    $('#form-edit-cerita-alumni').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-cerita-alumni').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.alumni-story") }}/'+id+'/update',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableCeritaAlumni').DataTable().ajax.reload();
            $('#btn-edit-cerita-alumni-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-cerita-alumni-'+key).text(value[0]);
            })
          }
          $('#btn-add-cerita-alumni').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-cerita-alumni-'+key).text(value[0]);
          })
          $('#btn-add-cerita-alumni').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })



    $('#btn-delete-cerita-alumni').click(function(e){
      $('.btn-delete-cerita-alumni').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      e.preventDefault();
      var id = $(this).attr('data-tw-id');
      $.ajax({
          type: 'DELETE',
          url: '{{ route("portal.display.alumni-story") }}/'+id+'/destroy',
          success: function (response) {
              $('#dataTableCeritaAlumni').DataTable().ajax.reload();
              $('.btn-delete-cerita-alumni').removeClass('btn-light').addClass('btn-danger').text('Delete');
              $('#btn-delete-cerita-alumni-cancel').click();
          },
          error : function(err){
              $('.err').text(err.responseJSON.message ?? err.responseJSON.error);
              setTimeout(() => {
                  $('.err').text('');
              }, 5000);
              $('.btn-delete-cerita-alumni').removeClass('btn-light').addClass('btn-danger').text('Delete');
          },
      })
  })


  })


function editDataCeritaAlumni(id){
    $('.btn-edit-cerita-alumni').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-edit-cerita-alumni')[0].reset();
    $('.err').text('');

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route("portal.display.alumni-story") }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit-cerita-alumni').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $("#input-edit-cerita-alumni-nama").val(response.nama)
            $("#input-edit-cerita-alumni-tahun").val(response.tahun)
            $("#input-edit-cerita-alumni-cerita").val(response.cerita)
            $('.btn-edit-cerita-alumni').addClass('btn-custom-warning').removeClass('btn-light').text('Update');
        },
    })
}
</script>