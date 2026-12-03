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
                          <div class="grid grid-cols-12 gap-4">
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-achievement_severity_id" class="form-label">Tingkat Prestasi <span class="text-danger">*</span></label>
                            <select id="input-edit-achievement_severity_id" name="achievement_severity_id" class="form-control">
                                <option value="">Pilih Tingkat Prestasi</option>
                                @foreach($severities as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-achievement_severity_id"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-code" class="form-label">Kode <span class="text-danger">*</span></label>
                            <input id="input-edit-code" name="code" type="text" class="form-control">
                            <div class="form-help text-danger err err-code"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-name" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input id="input-edit-name" name="name" type="text" class="form-control">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-point" class="form-label">Poin <span class="text-danger">*</span></label>
                            <input id="input-edit-point" name="point" type="number" class="form-control" min="0">
                            <div class="form-help text-danger err err-point"></div>
                        </div>
                          <div class="col-span-12">
                            <label for="input-edit-description" class="form-label">Deskripsi</label>
                            <textarea id="input-edit-description" name="description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>
                          <div class="col-span-12">
                            <label class="flex items-center"><input id="input-edit-is_active" name="is_active" type="checkbox" value="1" class="form-check-input mr-2"> Aktif</label>
                            <div class="form-help text-danger err err-is_active"></div>
                        </div>
                          </div>

                          <div class="mt-4">
                              <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                              <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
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
              url: '{{ route($route) }}/'+id+'/update',
              success: function (response) {
                  if (response.status == true) {
                      $('#datatable').DataTable().ajax.reload();
                      $('#btn-edit-cancel').click();
                  } else {
                      $.each(response.errors ?? {}, function(key, value) {
                          $('.err-'+key).text(value[0]);
                      })
                  }
                  $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
              },
              error : function(err){
                  $.each(err.responseJSON?.errors ?? {}, function(key, value) {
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
            $('#input-edit-achievement_severity_id').val(response.achievement_severity_id);
            $('#input-edit-code').val(response.code);
            $('#input-edit-name').val(response.name);
            $('#input-edit-point').val(response.point);
            $('#input-edit-description').val(response.description);
            $('#input-edit-is_active').prop('checked', !!response.is_active);
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->
