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
                        <div class="col-span-12">
                            <label for="input-edit-name" class="form-label">Nama Dokumen <span class="text-danger">*</span></label>
                            <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Kartu Keluarga">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-is_required" class="form-label">Jenis <span class="text-danger">*</span></label>
                            <select id="input-edit-is_required" name="is_required" class="form-select">
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-slate-500">Wajib: pendaftar harus mengunggah. Opsional: boleh dikosongkan.</div>
                            <div class="form-help text-danger err err-is_required"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-is_active" class="form-label">Status <span class="text-danger">*</span></label>
                            <select id="input-edit-is_active" name="is_active" class="form-select">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                            <div class="form-help text-slate-500">Dokumen nonaktif tidak muncul di form pendaftaran.</div>
                            <div class="form-help text-danger err err-is_active"></div>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label">Format File <span class="text-danger">*</span></label>
                            <div class="flex flex-wrap gap-4">
                                @foreach ($extensions as $value => $label)
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" name="allowed_extensions[]" value="{{ $value }}" class="form-check-input mr-2 ext-edit">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            <div class="form-help text-danger err err-allowed_extensions"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-max_size_kb" class="form-label">Ukuran Maksimal (KB) <span class="text-danger">*</span></label>
                            <input id="input-edit-max_size_kb" name="max_size_kb" type="number" min="100" max="10240" value="2048" class="form-control">
                            <div class="form-help text-slate-500">2048 KB = 2 MB. Maksimal 10240 KB.</div>
                            <div class="form-help text-danger err err-max_size_kb"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-sort_order" class="form-label">Urutan Tampil <span class="text-danger">*</span></label>
                            <input id="input-edit-sort_order" name="sort_order" type="number" min="0" value="0" class="form-control">
                            <div class="form-help text-danger err err-sort_order"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-edit-description" class="form-label">Deskripsi / Petunjuk</label>
                            <textarea id="input-edit-description" name="description" rows="3" class="form-control" placeholder="Contoh: Scan asli, tulisan terbaca jelas."></textarea>
                            <div class="form-help text-danger err err-description"></div>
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
            $('#input-edit-name').val(response.name);
            $('#input-edit-is_required').val(response.is_required ? 1 : 0);
            $('#input-edit-is_active').val(response.is_active ? 1 : 0);
            $('.ext-edit').each(function() {
                $(this).prop('checked', (response.allowed_extensions || []).includes($(this).val()));
            });
            $('#input-edit-max_size_kb').val(response.max_size_kb);
            $('#input-edit-sort_order').val(response.sort_order);
            $('#input-edit-description').val(response.description);
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->
