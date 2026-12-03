    <!-- BEGIN: Delete Confirmation Modal -->
    <div id="delete-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-sm">
          <div class="modal-content">
              <div class="modal-body p-0">
                  <div class="p-5 text-center">
                      <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i> 
                      <div class="text-3xl mt-5">Apa kamu yakin?</div>
                      <div class="text-slate-500 mt-2">
                          Apakah Anda benar-benar ingin menghapus catatan ini? 
                          <br>
                          Proses ini tidak dapat dibatalkan.
                      </div>
                      <div class="err text-slate-500 text-danger"></div>
                  </div>
                  <div class="px-5 pb-8 text-center">
                      <button type="button" data-tw-dismiss="modal" id="btn-delete-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                      <button type="button" data-tw-id="" id="btn-delete" class="btn btn-danger w-24">Hapus </button>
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
        
        $('#btn-delete').click(function(e){
            $('.btn-delete').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
            $('.err').text('');
            e.preventDefault();
            var id = $(this).attr('data-tw-id');
            $.ajax({
                type: 'DELETE',
                url: '{{ url(\Request::route()->getName()) }}/'+id+'/destroy',
                success: function (response) {
                    $('#datatable').DataTable().ajax.reload();
                    $('.btn-delete').removeClass('btn-light').addClass('btn-danger').text('Delete');
                    $('#btn-delete-cancel').click();
                },
                error : function(err){
                    $('.err').text(err.responseJSON.message ?? err.responseJSON.error);
                    setTimeout(() => {
                        $('.err').text('');
                    }, 5000);
                    $('.btn-delete').removeClass('btn-light').addClass('btn-danger').text('Delete');
                },
            })
        })
    })
  </script>
  <!-- END: Delete Confirmation Modal -->