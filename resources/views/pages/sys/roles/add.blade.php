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
                            <label for="input-add-name" class="form-label">Nama</label>
                            <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Nama">
                            <div class="form-help text-danger err err-name"></div>
                        </div>
                        <div class="mt-3">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" id="btn-add" class="btn btn-add btn-custom-warning w-24"> Simpan </button>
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
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'Accept': 'application/json'
      }
    });

    $('#form-add').on('submit', function(e) {
      e.preventDefault();
      var $btn = $('#btn-add');
      $btn.removeClass('btn-custom-warning').addClass('btn-light').prop('disabled', true).text('Loading...');
      $('#form-add .err').text('');

      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        // sebelumnya: url(Request::route()->getName()) => "/sys.roles" (bukan route yang ada)
        url: '{{ route("sys.roles.store") }}',
        success: function(response) {
          if (response && response.status === true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
          } else {
            Swal.fire('Gagal', (response && response.message) || 'Respons tidak dikenali.', 'error');
          }
        },
        error: function(err) {
          var json = err.responseJSON || {};
          if (json.errors) {
            $.each(json.errors, function(key, value) { $('#form-add .err-' + key).text(value[0]); });
          } else {
            Swal.fire('Gagal (HTTP ' + err.status + ')', json.message || json.error || 'Terjadi kesalahan.', 'error');
          }
        },
        complete: function() {
          $btn.removeClass('btn-light').addClass('btn-custom-warning').prop('disabled', false).text('Simpan');
        }
      });
    });
  });

  function add() {
    $('#form-add')[0].reset();
    $('#form-add .err').text('');
  }
</script>