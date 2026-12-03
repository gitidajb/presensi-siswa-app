<!-- BEGIN: Modal Add -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="flex flex-col sm:flex-row items-center pb-5">
                        <h2 class="font-medium text-lg mr-auto">
                            Tambah {{ $title }}
                        </h2>
                    </div>
                    <form action="{{ route($route.'.store') }}" id="form-add" enctype="multipart/form-data" method="post">
                        @csrf

                        <div class="grid grid-cols-12 gap-x-6 mt-5">

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-add-time_period" class="form-label">Periode Jam Pelajaran</label>
                                    <input id="input-add-time_period" name="time_period" type="number" class="form-control" placeholder="Contoh: Jam 1, Jam 2">
                                    <div class="form-help text-danger err err-time_period"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-add-start_time" class="form-label">Jam Mulai</label>
                                    <input id="input-add-start_time" name="start_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-start_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-add-end_time" class="form-label">Jam Selesai</label>
                                    <input id="input-add-end_time" name="end_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-end_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-add-description" class="form-label">Deskripsi</label>
                                    <textarea id="input-add-description" name="description" class="form-control" placeholder="Deskripsi (opsional)"></textarea>
                                    <div class="form-help text-danger err err-description"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" id="btn-add" class="btn btn-custom-warning w-24">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END: Modal Add -->

<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        $('#form-add').on('submit', function(e) {
            e.preventDefault();
            $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
            $('.err').text('');
            $.ajax({
                type: 'POST',
                data: new FormData(this),
                processData: false,
                contentType: false,  
                cache: false,
                url: $(this).attr('action'),
                success: function(response) {
                    if (response.status == true) {
                        $('#datatable').DataTable().ajax.reload();
                        $('#btn-add-cancel').click();
                        Swal.fire('Sukses', response.message, 'success');
                    } else {
                        $.each(response.errors, function(key, value) {
                            $('.err-'+key).text(value[0]);
                        })
                    }
                    $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
                },
                error: function(err) {
                    $.each(err.responseJSON.errors, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                    $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
                },
            })
        })
    })

    function add() {
        $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('#form-add')[0].reset();
        $('.err').text('');
        $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
    }
</script>
