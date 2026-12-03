<script>
    // Hapus absensi (soft delete) dengan konfirmasi SweetAlert
    function hapus(id) {
        Swal.fire({
            title: 'Hapus Absensi?',
            text: 'Data absensi ini akan dihapus dari daftar.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                type: 'DELETE',
                url: '{{ route("std.attendance.destroy", ":id") }}'.replace(':id', id),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    if (response.status) {
                        $('#datatable').DataTable().ajax.reload(null, false);
                        Swal.fire('Terhapus!', response.message, 'success');
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function(err) {
                    var json = err.responseJSON || {};
                    Swal.fire('Terjadi kesalahan!', json.message || 'Data tidak dapat dihapus.', 'error');
                }
            });
        });
    }
</script>
