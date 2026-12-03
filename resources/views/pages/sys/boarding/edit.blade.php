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
                            <div class="form-help text-danger err err-general mb-3"></div>

                            <div>
                            <label for="input-edit-code" class="form-label">Kode Asrama</label>
                            <input id="input-edit-code" name="code" type="text" class="form-control" placeholder="Contoh: AST-PA">
                            <div class="form-help text-danger err err-code"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-name" class="form-label">Nama Asrama</label>
                            <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Nama Asrama">
                            <div class="form-help text-danger err err-name"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-type" class="form-label">Jenis</label>
                            <select id="input-edit-type" name="type" class="form-control">
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" @selected($type === 'Campur')>{{ $type }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-type"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-capacity" class="form-label">Kapasitas</label>
                            <input id="input-edit-capacity" name="capacity" type="number" min="1" class="form-control" placeholder="Kosongkan bila tanpa batas">
                            <div class="form-help text-danger err err-capacity"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-supervisor_name" class="form-label">Pembina Asrama</label>
                            <input id="input-edit-supervisor_name" name="supervisor_name" type="text" class="form-control" placeholder="Nama pembina / musyrif">
                            <div class="form-help text-danger err err-supervisor_name"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-location" class="form-label">Lokasi</label>
                            <input id="input-edit-location" name="location" type="text" class="form-control" placeholder="Contoh: Gedung A lantai 2">
                            <div class="form-help text-danger err err-location"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-edit-description" class="form-label">Deskripsi</label>
                            <textarea id="input-edit-description" name="description" rows="2" class="form-control" placeholder="Deskripsi"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>

                        <div class="mt-3">
                            <label class="flex items-center"><input id="input-edit-is_active" name="is_active" type="checkbox" value="1" class="form-check-input mr-2" > Aktif</label>
                            <div class="form-help text-danger err err-is_active"></div>
                        </div>

                        <div class="mt-3">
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
                    $.each(response.data, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                }
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
            error : function(err){
                var json = err.responseJSON || {};
                $.each(json.errors || {}, function(key, value) {
                    $('#form-edit .err-'+key).text(value[0]);
                })
                if (!json.errors && json.message) { $('#form-edit .err-general').text(json.message); }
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
            $('#input-edit-code').val(response.code)
            $('#input-edit-name').val(response.name)
            $('#input-edit-type').val(response.type)
            $('#input-edit-capacity').val(response.capacity)
            $('#input-edit-supervisor_name').val(response.supervisor_name)
            $('#input-edit-location').val(response.location)
            $('#input-edit-description').val(response.description)
            $('#input-edit-is_active').prop('checked', !!response.is_active)
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->