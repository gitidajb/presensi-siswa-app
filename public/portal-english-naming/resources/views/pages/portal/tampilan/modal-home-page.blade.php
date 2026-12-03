<div id="modal-add-home-page" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah Section Home Page
                      </h2>
                  </div>
                  <form action="" id="form-add-home-page" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-add-home-page-title" class="form-label">Title</label>
                          <input id="input-add-home-page-title" name="title" type="text" class="form-control" placeholder="Title">
                          <div class="form-help text-danger err err-add-home-page-title"></div>
                        </div>

                        <div>
                          <label for="input-add-home-page-description" class="form-label">Description</label>
                          <textarea id="input-add-home-page-description" name="description" class="form-control" placeholder="Description"></textarea>
                          <div class="form-help text-danger err err-add-home-page-description"></div>
                        </div>

                        <div class="mt-3">
                          <label for="input-add-portal_menu_id" class="form-label">Menu</label>
                          <select name="portal_menu_id" class="form-control" id="input-add-portal_menu_id"></select>
                          <div class="form-help text-danger err err-portal_menu_id"></div>
                        </div>

                        <div class="form-check form-switch flex flex-col items-start mt-3">
                          <label for="post-form-5" class="form-check-label ml-0 mb-2">Background</label>
                          <input id="post-form-5" name="is_background" value="1" class="form-check-input" type="checkbox">
                        </div>

                        
                        <div class="mt-3">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-home-page-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add-home-page" class="btn btn-add-home-page btn-custom-warning w-24"> Simpan </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="edit-home-page-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Edit Section Home Page
                      </h2>
                  </div>
                  <form action="" id="form-edit-home-page" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        
                        <div>
                          <label for="input-edit-home-page-title" class="form-label">Title</label>
                          <input id="input-edit-home-page-title" name="title" type="text" class="form-control" placeholder="Title">
                          <div class="form-help text-danger err err-edit-home-page-title"></div>
                        </div>

                        <div>
                          <label for="input-edit-home-page-description" class="form-label">Description</label>
                          <textarea id="input-edit-home-page-description" name="description" class="form-control" placeholder="Description"></textarea>
                          <div class="form-help text-danger err err-edit-home-page-description"></div>
                        </div>

                        <div class="mt-3">
                          <label for="input-edit-portal_menu_id" class="form-label">Menu</label>
                          <select name="portal_menu_id" class="form-control" id="input-edit-portal_menu_id"></select>
                          <div class="form-help text-danger err err-portal_menu_id"></div>
                        </div>

                        <div class="form-check form-switch flex flex-col items-start mt-3">
                          <label for="input-edit-home-page-is_background" class="form-check-label ml-0 mb-2">Background</label>
                          <input id="input-edit-home-page-is_background" name="is_background" value="1" class="form-check-input" type="checkbox">
                        </div>

                        <div class="mt-3">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-home-page-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" data-tw-id="" id="btn-edit-home-page" class="btn btn-edit-home-page btn-custom-warning w-24"> Update </button>
                        </div>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>



<div id="delete-home-page-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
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
                  <button type="button" data-tw-dismiss="modal" id="btn-delete-home-page-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                  <button type="button" data-tw-id="" id="btn-delete-home-page" class="btn btn-danger w-24">Hapus </button>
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
    

    $('#form-add-home-page').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-home-page').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.section.store") }}',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableHomePage').DataTable().ajax.reload();
            $('#btn-add-home-page-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-home-page-'+key).text(value[0]);
            })
          }
          $('#btn-add-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-home-page-'+key).text(value[0]);
          })
          $('#btn-add-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })


    $('#form-edit-home-page').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add-home-page').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      var id = $(this).attr('data-tw-id');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ route("portal.display.section") }}/'+id+'/update',
        success: function (response) {
          if (response.status == true) {
            $('#dataTableHomePage').DataTable().ajax.reload();
            $('#btn-edit-home-page-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-add-home-page-'+key).text(value[0]);
            })
          }
          $('#btn-add-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-add-home-page-'+key).text(value[0]);
          })
          $('#btn-add-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })



    $('#btn-delete-home-page').click(function(e){
      $('.btn-delete-home-page').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      e.preventDefault();
      var id = $(this).attr('data-tw-id');
      $.ajax({
          type: 'DELETE',
          url: '{{ route("portal.display.section") }}/'+id+'/destroy',
          success: function (response) {
              $('#dataTableHomePage').DataTable().ajax.reload();
              $('.btn-delete-home-page').removeClass('btn-light').addClass('btn-danger').text('Delete');
              $('#btn-delete-home-page-cancel').click();
          },
          error : function(err){
              $('.err').text(err.responseJSON.message ?? err.responseJSON.error);
              setTimeout(() => {
                  $('.err').text('');
              }, 5000);
              $('.btn-delete-home-page').removeClass('btn-light').addClass('btn-danger').text('Delete');
          },
      })
    })


  })


function editDataHomePage(id){
    $('.btn-edit-home-page').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-edit-home-page')[0].reset();
    $('.err').text('');


    $.ajax({
      type: 'GET',
      dataType: 'json',
      url: '{{ route("portal.display.section.menu") }}',
      success: function (response) {
        $('#input-edit-portal_menu_id').html('<option value=""> -- Pilih Menu -- </option>');
        $.each(response, function(key, value) {
          $('#input-edit-portal_menu_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
      }
    })
    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route("portal.display.section") }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit-home-page').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $("#input-edit-home-page-title").val(response.title)
            $("#input-edit-home-page-description").val(response.description)
            if (response.is_background) {
              $("#input-edit-home-page-is_background").attr('checked', true);
            } else {
              $("#input-edit-home-page-is_background").attr('checked', false);
            }
            setTimeout(() => {
              $('#input-edit-portal_menu_id').val(response.portal_menu_id);
              $('.btn-edit-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            }, 1000);
        },
    })
}


function addHomePage(){
  $('.btn-add-home-page').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
  $('#form-add-home-page')[0].reset();
  $('.err-add-home-page').text('');
  $.ajax({
    type: 'GET',
    dataType: 'json',
    url: '{{ route("portal.display.section.menu") }}',
    success: function (response) {
      $('#input-add-portal_menu_id').html('<option value=""> -- Pilih Menu -- </option>');
      $.each(response, function(key, value) {
        $('#input-add-portal_menu_id').append('<option value="'+value.id+'">'+value.name+'</option>');
      })
      $('#btn-add-home-page').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
    }
  })
}
</script>