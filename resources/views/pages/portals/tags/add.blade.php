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
                            <label for="input-add-name" class="form-label">Name</label>
                            <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Name">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                        
                        <div class="mt-3">
                            <label for="input-add-slug" class="form-label">Slug</label>
                            <input id="input-add-slug" name="slug" type="text" class="form-control" placeholder="Slug">
                            <div class="form-help text-danger err err-slug"></div>
                        </div>


                        <div class="mt-3">
                            <label for="input-add-color" class="form-label">Color</label>
                            <input id="input-add-color" name="color" type="color" class="form-control" placeholder="Color">
                            <div class="form-help text-danger err err-color"></div>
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

    $('#input-add-name').on('keyup', function() {
      var name = $(this).val();
      var slug = name.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '');
      $('#input-add-slug').val(slug);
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
        url: '{{ route(\Request::route()->getName()) }}',
        success: function (response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
            $('#form-add')[0].reset();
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
      url: '{{ route("sys.users") }}?column=role_id&&value=2',
      success: function (response) {
        $.each(response, function(key, value) {
          $('#input-add-wali_kelas_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
        $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
      },
    })

  }
</script>