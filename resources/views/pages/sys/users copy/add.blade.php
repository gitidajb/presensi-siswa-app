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
                        <div>
                            <label for="input-add-username" class="form-label">Username</label>
                            <input id="input-add-username" name="username" type="text" class="form-control" placeholder="Username">
                            <div class="form-help text-danger err err-username"></div>
                        </div>
                        <div>
                            <label for="input-add-email" class="form-label">Email</label>
                            <input id="input-add-email" name="email" type="text" class="form-control" placeholder="Email">
                            <div class="form-help text-danger err err-email"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-status" class="form-label">Status</label>
                            <select name="status" class="form-control" id="input-add-status">
                                <option value="active">Aktif</option>
                                <option value="inactive">Tidak Aktif</option>
                                <option value="out">Keluar</option>
                            </select>
                            <div class="form-help text-danger err err-status"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-personnel_id" class="form-label">Personnel (Opsional)</label>
                            <select name="personnel_id" class="form-control" id="input-add-personnel_id">
                                <option value="">-- Pilih Personnel --</option>
                            </select>
                            <div class="form-help text-danger err err-personnel_id"></div>
                        </div>

                        <div>
                            <label for="input-add-password" class="form-label">Password</label>
                            <input id="input-add-password" name="password" type="password" class="form-control" placeholder="Password">
                            <div class="form-help text-danger err err-password"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-avatar" class="form-label">Foto (Opsional)</label>
                            <input type="file" id="input-add-avatar" name="avatar" class="form-control">
                            <div class="form-help">Max: 2MB, Format: PNG, JPG, JPEG, GIF</div>
                            <div class="form-help text-danger err err-avatar"></div>
                        </div>
                        <div class="mt-3">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add" class="btn btn-add btn-custom-warning w-24">Simpan</button>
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
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

  })

  function add(){
    $('#input-add-personnel_id').html('<option value="">-- Pilih Personnel --</option>');
    $.ajax({
      type: 'GET',
      url: '{{ route("edu.teachers-and-staff") }}',
      success: function (response) {
        $.each(response, function(key, value) {
          $('#input-add-personnel_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
      },
    })
  }
</script>