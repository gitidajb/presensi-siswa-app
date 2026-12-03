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
                      <div class="preview">
                        @include($viewDir.'_form', ['p' => 'edit'])

                        <div class="mt-5">
                            <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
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
  $(document).ready(function() {
    $.ajaxSetup({
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    $('#form-edit').on('submit', function(e) {
      e.preventDefault();
      var $btn = $('#btn-edit');
      var id = $(this).attr('data-tw-id');
      $btn.removeClass('btn-custom-warning').addClass('btn-light').prop('disabled', true).text('Loading...');
      $('#form-edit .err').text('');

      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route($route) }}/' + id + '/update',
        success: function(response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-edit-cancel').click();
          } else {
            Swal.fire('Gagal', response.message, 'error');
          }
        },
        error: function(err) {
          var json = err.responseJSON || {};
          if (json.errors) {
            $.each(json.errors, function(key, value) { $('#form-edit .err-' + key).text(value[0]); });
          } else {
            Swal.fire('Gagal', json.message || json.error || 'Terjadi kesalahan.', 'error');
          }
        },
        complete: function() {
          $btn.removeClass('btn-light').addClass('btn-custom-warning').prop('disabled', false).text('Update');
        }
      });
    });
  });

  function editData(id) {
    $('#form-edit')[0].reset();
    $('#form-edit .err').text('');
    AvatarCropper.reset('user-edit');

    $.ajax({
      type: 'GET',
      dataType: 'json',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
      url: '{{ route($route) }}/' + id + '/edit',
      success: function(response) {
        $('#form-edit').attr('data-tw-id', response.id);
        $('#form-edit [name=_token]').val('{{ csrf_token() }}');
        $('#form-edit [name=username]').val(response.username);
        $('#form-edit [name=email]').val(response.email);
        $('#form-edit [name=phone_number]').val(response.phone_number);
        $('#form-edit [name=gender]').val(response.gender);
        $('#form-edit [name=status]').val(response.status);
        $('#form-edit [name=role_id]').val(response.role_id);
        $('#form-edit [name=personnel_id]').val(response.personnel_id);
        AvatarCropper.reset('user-edit', response.avatar_url);
      },
      error: function(err) {
        var json = err.responseJSON || {};
        Swal.fire('Gagal', json.message || json.error || 'Data tidak dapat dimuat.', 'error');
      }
    });
  }
</script>
<!-- END: edit Confirmation Modal -->