<!-- BEGIN: Modal Edit -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="flex flex-col sm:flex-row items-center pb-5">
                        <h2 class="font-medium text-lg mr-auto">
                            Edit {{ $title }}
                        </h2>
                    </div>
                    <form action="" id="form-edit" enctype="multipart/form-data" method="post">
                        @csrf
                        @method('POST')
                        <input type="hidden" id="input-edit-id">

                        <div class="grid grid-cols-12 gap-x-6 mt-5">

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-edit-time_period" class="form-label">Periode Jam Pelajaran</label>
                                    <input id="input-edit-time_period" name="time_period" type="number" class="form-control" placeholder="Contoh: Jam 1, Jam 2">
                                    <div class="form-help text-danger err err-time_period"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-start_time" class="form-label">Jam Mulai</label>
                                    <input id="input-edit-start_time" name="start_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-start_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-end_time" class="form-label">Jam Selesai</label>
                                    <input id="input-edit-end_time" name="end_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-end_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-edit-description" class="form-label">Deskripsi</label>
                                    <textarea id="input-edit-description" name="description" class="form-control" placeholder="Deskripsi (opsional)"></textarea>
                                    <div class="form-help text-danger err err-description"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" id="btn-edit" class="btn btn-custom-warning w-24">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END: Modal Edit -->

<script>
    $(document).ready(function() {
        $('#form-edit').on('submit', function(e) {
            e.preventDefault();
            $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
            $('.err').text('');
            const id = $('#input-edit-id').val();
            $.ajax({
                type: 'POST',
                data: new FormData(this),
                processData: false,
                contentType: false,  
                cache: false,
                url: '{{ route("edu.session-time.update", ":id") }}'.replace(':id', id),
                success: function(response) {
                    if (response.status == true) {
                        $('#datatable').DataTable().ajax.reload();
                        $('#btn-edit-cancel').click();
                        Swal.fire('Sukses', response.message, 'success');
                    } else {
                        $.each(response.errors, function(key, value) {
                            $('.err-'+key).text(value[0]);
                        })
                    }
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
                error: function(err) {
                    $.each(err.responseJSON.errors, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
            })
        })
    })
</script>
