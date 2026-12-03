    <!-- BEGIN: edit Confirmation Modal -->
    <div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="intro-y box">
                  <div id="input" class="p-5">
                      <div class="flex flex-col sm:flex-row items-center pb-5">
                          <h2 class="font-medium text-base mr-auto">
                            Edit {{ $title }}
                          </h2>
                      </div>
                        <form id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                            @csrf
                            <div class="preview">

                            <!-- Nama Lembaga -->
                            <div>
                                <label for="input-edit-name" class="form-label">Nama Lembaga</label>
                                <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Nama lembaga">
                                <div class="form-help text-danger err err-name"></div>
                            </div>

                            <!-- Slogan -->
                            <div class="mt-3">
                                <label for="input-edit-slogan" class="form-label">Slogan (Opsional)</label>
                                <input id="input-edit-slogan" name="slogan" type="text" class="form-control" placeholder="Slogan">
                                <div><small class="text-slate-500 logo-note hide">Akan ditampilkan di header web sekolah</small></div>
                                <div class="form-help text-danger err err-slogan"></div>
                            </div>

                            <!-- Tingkat Sekolah -->
                            <div class="mt-3">
                                <label for="input-edit-school_level_id" class="form-label">Tingkat Sekolah</label>
                                <select name="school_level_id" class="form-control" id="input-edit-school_level_id">
                                <option value="">-- Pilih Tingkat --</option>
                                @foreach($schoolLevels as $level)
                                    <option value="{{ $level->id }}">{{ $level->name }}</option>
                                @endforeach
                                </select>
                                <div class="form-help text-danger err err-school_level_id"></div>
                            </div>

                            <!-- Kepala Sekolah -->
                            <div class="mt-3">
                                <label for="input-edit-principal_name" class="form-label">Kepala Sekolah (Opsional)</label>
                                <input id="input-edit-principal_name" name="principal_name" type="text" class="form-control" placeholder="Nama kepala sekolah">
                                <div class="form-help text-danger err err-principal_name"></div>
                            </div>

                            <!-- Nomor Telepon -->
                            <div class="mt-3">
                                <label for="input-edit-phone_number" class="form-label">Nomor Telepon</label>
                                <input id="input-edit-phone_number" name="phone_number" type="text" class="form-control" placeholder="Nomor telepon">
                                <div class="form-help text-danger err err-phone_number"></div>
                            </div>

                            <!-- Email -->
                            <div class="mt-3">
                                <label for="input-edit-email" class="form-label">Email</label>
                                <input id="input-edit-email" name="email" type="email" class="form-control" placeholder="Email lembaga">
                                <div class="form-help text-danger err err-email"></div>
                            </div>

                            <!-- Status -->
                            <div class="mt-3">
                                <label for="input-edit-status" class="form-label">Status</label>
                                <select name="status" class="form-control" id="input-edit-status">
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                                </select>
                                <div class="form-help text-danger err err-status"></div>
                            </div>

                            <!-- Tombol -->
                            <div class="mt-5 flex justify-end space-x-2">
                                <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24">Batal</button>
                                <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning w-24">Update</button>
                            </div>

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
            url: '{{ url(\Request::route()->getName()) }}/'+id+'/update',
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
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-edit')[0].reset();
    $('.err').text('');

    if (id == 1) {
        $('.logo-note').removeClass('hide');
    } else {
        $('.logo-note').addClass('hide');
    }

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ url(\Request::route()->getName()) }}/'+id+'/edit',
        success: function (response) {
            console.log(response);
            
            $('#input-edit-name').val(response.name);
            $('#input-edit-slogan').val(response.slogan);
            $('#input-edit-school_level_id').val(response.school_level_id);
            $('#input-edit-principal_name').val(response.principal_name);
            $('#input-edit-phone_number').val(response.phone_number);
            $('#input-edit-email').val(response.email);
            $('#input-edit-status').val(response.status);
            $('#form-edit').attr('data-tw-id', response.id);
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->