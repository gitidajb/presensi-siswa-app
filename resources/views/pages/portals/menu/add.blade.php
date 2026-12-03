<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Buat {{ ucfirst(segments()) }}
                      </h2>
                      <a data-tw-dismiss="modal" href="javascript:;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="x" data-lucide="x" class="lucide lucide-x w-8 h-8 text-slate-400"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                      </a>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <textarea name="icons" id="add_icons" class="hide"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-layers-3"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"></path><path d="m6.08 9.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path><path d="m6.08 14.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path></svg></textarea>
                      <input type="hidden" id="add_parent_id" name="parent_id" value="">
                      <div class="preview">

                        <div>
                          <label for="input-add-name" class="form-label">Menu</label>
                          <div class="input-group">
                              <div id="icon-add-preview"  data-tw-toggle="modal" data-tw-target="#add-confirmation-modal-icons" class="input-group-text icon-add-preview">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-layers-3"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"></path><path d="m6.08 9.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path><path d="m6.08 14.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path></svg>
                              </div>
                              <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Menu">
                          </div>
                          <div class="form-help text-danger err err-name"></div>
                        </div>
                      
                        <div class="mt-3">
                          <label for="input-add-order" class="form-label">Urutan Posisi</label>
                          <input id="input-add-name" name="order" type="number" class="form-control" placeholder="Urutan Posisi">
                          <div class="form-help text-danger err err-order"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-status" class="form-label">Status</label>
                            <select name="status" class="form-control" id="input-add-status">
                                <option value="true">AKTIF</option>
                                <option value="false">TIDAK AKTIF</option>
                            </select>
                            <div class="form-help text-danger err err-status"></div>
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

<div id="add-confirmation-modal-icons" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Pilih Menu Icons
                      </h2>
                      <a data-tw-dismiss="modal" href="javascript:;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="x" data-lucide="x" class="lucide lucide-x w-8 h-8 text-slate-400"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                      </a>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        @include('pages.portal.'.request()->route()->getName().'.icons.icons')
                      </div>
                      <button type="button" data-tw-dismiss="modal" id="btn-add-icon-close" class="btn btn-outline-secondary w-24 hide mr-1"></button>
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
    
    $('.get-icons').click(function(){
      $(this).find('svg').addClass('w-4 h-4')
      var svg = $(this).html();
      $(this).find('svg').removeClass('w-4 h-4')
      
      if ($('#edit-confirmation-modal-icons').hasClass('show')) {
        $('#icon-edit-preview').html(svg)
        $('#edit_icons').val(svg)
        $('#btn-edit-icon-close').click();
      } else{
        $('#icon-add-preview').html(svg)
        $('#add_icons').val(svg)
        $('#btn-add-icon-close').click();
      }
    })
    

    $('#form-add').on('submit',function(e){
      e.preventDefault();
      $('#form-edit')[0].reset();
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
        url: '{{ url(\Request::route()->getName()) }}',
        success: function (response) {
          if (response.status == true) {
            window.location.reload();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

  })

  function add(id, parent_id){
    $('#add_parent_id').val(id);
  }
  
</script>