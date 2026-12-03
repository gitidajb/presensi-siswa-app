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
                            <label for="input-add-nama_lembaga" class="form-label">Nama lembaga</label>
                            <input id="input-add-nama_lembaga" name="nama_lembaga" type="text" class="form-control" placeholder="Nama lembaga">
                            <div class="form-help text-danger err err-nama_lembaga"></div>
                        </div>

                        <div>
                          <label for="input-add-slogan" class="form-label">Slogan (Opsional) </label>
                          <input id="input-add-slogan" name="slogan" type="text" class="form-control" placeholder="Slogan">
                          <div class="form-help text-danger err err-slogan"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-add-tingkat" class="form-label">Tingkat Sekolah</label>
                            <select name="tingkat" class="form-control" id="input-add-tingkat">
                                <option value="Sekolah Dasar">Sekolah Dasar</option>
                                <option value="Menengah Pertama">Menengah Pertama</option>
                                <option value="Menengah Atas">Menengah Atas</option>
                                <option value="Menengah Kejuruan">Menengah Kejuruan</option>
                            </select>
                            <div class="form-help text-danger err err-tingkat"></div>
                        </div>

                        <div>
                          <label for="input-add-nama_kepala_sekolah" class="form-label">Kepala Sekolah (Opsional)</label>
                          <input id="input-add-nama_kepala_sekolah" name="nama_kepala_sekolah" type="text" class="form-control" placeholder="Kepala Sekolah ">
                          <div class="form-help text-danger err err-nama_kepala_sekolah"></div>
                        </div>

                        <div>
                            <label for="input-add-nomor_telepon" class="form-label">Nomor Telepone</label>
                            <input id="input-add-nomor_telepon" name="nomor_telepon" type="text" class="form-control" placeholder="Nomor Telepone">
                            <div class="form-help text-danger err err-nomor_telepon"></div>
                        </div>

                        <div>
                            <label for="input-add-email" class="form-label">Email</label>
                            <input id="input-add-email" name="email" type="email" class="form-control" placeholder="Email">
                            <div class="form-help text-danger err err-email"></div>
                        </div>

                        <div class="mt-3">
                          <label for="input-add-status" class="form-label">Status</label>
                          <select name="status" class="form-control" id="input-add-status">
                            <option value="Aktif">Aktif</option>
                            <option value="Tidak Aktif"> Tidak Aktif</option>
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
        url: '{{ url(\Request::route()->getName()) }}',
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
    $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#input-add-wali_kelas_id').html('<option value=""> -- Pilih Wali Kelas -- </option>');
    $.ajax({
      type: 'GET',
      url: '{{ route("users") }}?column=role_id&&value=2',
      success: function (response) {
        $.each(response, function(key, value) {
          $('#input-add-wali_kelas_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
        $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
      },
    })

  }
</script>