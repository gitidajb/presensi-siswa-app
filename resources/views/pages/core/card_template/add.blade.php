<!-- BEGIN: Add Template Modal -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto" id="form-title">
                    Tambah Template Baru
                </h2>
                <button type="button" class="btn-close" data-tw-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="templateForm" method="POST" action="{{ route('core.card-template.store') }}">
                @csrf
                <div class="modal-body grid gap-4 gap-y-3">
                    <div>
                        <label for="name" class="form-label">Nama Template <span class="text-red-600">*</span></label>
                        <input id="name" type="text" name="name" class="form-control" placeholder="Masukkan nama template" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary w-24">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#templateForm').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var url = form.attr('action');
            var method = form.attr('method');
            var data = form.serialize();
            
            $.ajax({
                url: url,
                type: method,
                data: data,
                success: function(response) {
                    if (response.status || response.success) {
                        // Dismiss modal
                        $('[data-tw-dismiss="modal"]').click();
                        
                        // Reload DataTable after modal closes
                        $('#cardtemplates-table').DataTable().draw();

                        // Show success Swal
                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.message || 'Template berhasil dibuat',
                            icon: 'success',
                            showCancelButton: false,
                            confirmButtonText: 'Lanjut Edit'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = '{{ route("core.card-template.edit", ":id") }}'.replace(':id', response.data.id);
                            }
                        });
                        
                    }
                },
                error: function(xhr) {
                    var errors = xhr.responseJSON?.errors || {};
                    var message = xhr.responseJSON?.message || 'Gagal menyimpan template';
                    
                    if (Object.keys(errors).length > 0) {
                        var errorMessages = Object.values(errors).flat().join('\n');
                        Swal.fire('Error!', errorMessages, 'error');
                    } else {
                        Swal.fire('Error!', message, 'error');
                    }
                }
            });
        });
    });
</script>
<!-- END: Add Template Modal -->
