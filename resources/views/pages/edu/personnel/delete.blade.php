<!-- BEGIN: Modal Delete -->
<div id="delete-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Hapus {{ $title }}</h2>
                <button class="btn-close" data-tw-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Apakah anda yakin akan menghapus data ini?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary w-20 mr-1" data-tw-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger w-20" id="confirm-delete">Hapus</button>
            </div>
        </div>
    </div>
</div>
<!-- END: Modal Delete -->

<script>
let deleteId = null;

$(document).on('click', '.delete-icon', function() {
    deleteId = $(this).data('id');
    $('#delete-confirmation-modal').show();
});

$('#confirm-delete').on('click', function() {
    const url = "{{ route($route.'.destroy', ':id') }}".replace(':id', deleteId);
    
    $.ajax({
        type: 'DELETE',
        url: url,
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            $('#delete-confirmation-modal').hide();
            $('#datatable').DataTable().ajax.reload();
            Swal.fire('Sukses', 'Data berhasil dihapus', 'success');
        },
        error: function(err) {
            Swal.fire('Error', 'Gagal menghapus data', 'error');
        }
    });
});
</script>
