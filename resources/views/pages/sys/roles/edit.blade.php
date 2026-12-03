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
                                <input type="hidden" name="school_institution_id" value="{{ session('lembaga')->id }}">
                                <label for="input-add-name" class="form-label">Nama</label>
                                <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Nama">
                                <div class="form-help text-danger err err-name"></div>
                            </div>
                            
                            <div class="mt-3">
                                <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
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
        $('#btn-edit').removeClass('btn-custom-warning').attr('type', 'button').addClass('btn-light').text('Loading...');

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
                $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors, function(key, value) {
                    $('.err-'+key).text(value[0]);
                })
                $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
            },
        })
    })

        

  })



function editData(id){
    $('#btn-edit').removeClass('btn-custom-warning').attr('type', 'button').addClass('btn-light').text('Loading...');
    $('#form-edit')[0].reset();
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
            $('[name=name]').val(response.name)
            $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->