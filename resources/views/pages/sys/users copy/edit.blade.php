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
                          {{-- @method('put') --}}
                          <div>
                                <label for="input-edit-username" class="form-label">Username</label>
                                <input id="input-edit-username" name="username" type="text" class="form-control" placeholder="Username">
                                <div class="form-help text-danger err err-username"></div>
                            </div>
                            
                            <div>
                                <label for="input-edit-email" class="form-label">Email</label>
                                <input id="input-edit-email" name="email" type="text" class="form-control" placeholder="Email">
                                <div class="form-help text-danger err err-email"></div>
                            </div>

                            <div class="mt-3">
                                <label for="input-edit-status" class="form-label">Status</label>
                                <select name="status" class="form-control" id="input-edit-status">
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Tidak Aktif</option>
                                    <option value="out">Keluar</option>
                                </select>
                                <div class="form-help text-danger err err-status"></div>
                            </div>

                            <div class="mt-3">
                                <label for="input-edit-personnel_id" class="form-label">Personnel (Opsional)</label>
                                <select name="personnel_id" class="form-control" id="input-edit-personnel_id">
                                    <option value="">-- Pilih Personnel --</option>
                                </select>
                                <div class="form-help text-danger err err-personnel_id"></div>
                            </div>

                            <div>
                                <label for="input-edit-password" class="form-label">Password (Opsional)</label>
                                <input id="input-edit-password" name="password" type="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                                <div class="form-help text-danger err err-password"></div>
                            </div>

                            <div class="mt-3">
                                <label for="input-edit-avatar" class="form-label">Foto (Opsional)</label>
                                <input type="file" id="input-edit-avatar" name="avatar" class="form-control">
                                <div class="form-help">Max: 2MB, Format: PNG, JPG, JPEG, GIF</div>
                                <div class="form-help text-danger err err-avatar"></div>
                            </div>
                            <div class="mt-3">
                                <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24">Update</button>
                            </div>

                          </div>                          </div>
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
                    $.each(response.data, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                }
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors, function(key, value) {
                    $('.err-'+key).text(value[0]);
                })
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
        })
    })

        

  })



function editData(id){

    $('#form-edit')[0].reset();
    $('.err').text('');

    $('#input-edit-personnel_id').html('<option value="">-- Pilih Personnel --</option>');

    $.ajax({
      type: 'GET',
      url: '{{ route("edu.teachers-and-staff") }}',
      success: function (response) {
        $.each(response, function(key, value) {
          $('#input-edit-personnel_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
      },
    })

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
            $('[name=username]').val(response.username)
            $('[name=email]').val(response.email)
            $('[name=status]').val(response.status)
            $('[name=personnel_id]').val(response.personnel_id)
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->