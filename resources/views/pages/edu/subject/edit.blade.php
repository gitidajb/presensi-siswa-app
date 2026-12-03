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

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-code" class="form-label">Kode Mata Pelajaran</label>
                                    <input id="input-edit-code" name="code" type="text" class="form-control" placeholder="Kode Mata Pelajaran">
                                    <div class="form-help text-danger err err-code"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-name" class="form-label">Nama Mata Pelajaran</label>
                                    <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Nama Mata Pelajaran">
                                    <div class="form-help text-danger err err-name"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-edit-description" class="form-label">Deskripsi</label>
                                    <textarea id="input-edit-description" name="description" class="form-control" placeholder="Deskripsi"></textarea>
                                    <div class="form-help text-danger err err-description"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <label class="form-label">
                                    <input type="checkbox" id="input-edit-is_active" name="is_active" value="1"> Aktif
                                </label>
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
                url: '{{ route("edu.subject.update", ":id") }}'.replace(':id', id),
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
