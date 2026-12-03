<!-- BEGIN: Modal Edit -->
<button data-tw-toggle="modal" class="hidden btn-modal-edit" data-tw-target="#edit-confirmation-modal"></button>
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
                    <form id="form-edit" enctype="multipart/form-data" method="post">
                        @csrf
                        @method('POST')
                        <input type="hidden" id="input-edit-id">

                        <div class="grid grid-cols-12 gap-x-6 mt-5">

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-day_of_week" class="form-label">Hari <span class="text-danger">*</span></label>
                                    <select id="input-edit-day_of_week" name="day_of_week" class="form-control" required>
                                        <option value="">Pilih Hari</option>
                                        <option value="0">Senin</option>
                                        <option value="1">Selasa</option>
                                        <option value="2">Rabu</option>
                                        <option value="3">Kamis</option>
                                        <option value="4">Jumat</option>
                                        <option value="5">Sabtu</option>
                                        <option value="6">Minggu</option>
                                    </select>
                                    <div class="form-help text-danger err err-day_of_week"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-class_id" class="form-label">Kelas <span class="text-danger">*</span></label>
                                    <select id="input-edit-class_id" name="class_id" class="form-control" required>
                                        <option value="">Pilih Kelas</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                                        @endforeach
                                    </select>   
                                    <div class="form-help text-danger err err-class_id"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-start_session_time_id" class="form-label">Jam Mulai Pelajaran <span class="text-danger">*</span></label>
                                    <select id="input-edit-start_session_time_id" name="start_session_time_id" class="form-control" required>
                                        <option value="">Pilih Jam Mulai Pelajaran</option>
                                        @foreach($sessionTimes as $sessionTime)
                                            <option value="{{ $sessionTime->id }}">{{ $sessionTime->time_period }} ({{ $sessionTime->start_time }} - {{ $sessionTime->end_time }})</option>
                                        @endforeach
                                    </select>
                                    <div class="form-help text-danger err err-start_session_time_id"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-end_session_time_id" class="form-label">Jam Selesai Pelajaran <span class="text-danger">*</span></label>
                                    <select id="input-edit-end_session_time_id" name="end_session_time_id" class="form-control" required>
                                        <option value="">Pilih Jam Selesai Pelajaran</option>
                                        @foreach($sessionTimes as $sessionTime)
                                            <option value="{{ $sessionTime->id }}">{{ $sessionTime->time_period }} ({{ $sessionTime->start_time }} - {{ $sessionTime->end_time }})</option>
                                        @endforeach
                                    </select>
                                    <div class="form-help text-danger err err-end_session_time_id"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-subject_id" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                                    <select id="input-edit-subject_id" name="subject_id" class="form-control" required>
                                        <option value="">Pilih Mata Pelajaran</option>
                                        @foreach($subjects as $subject)
                                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-help text-danger err err-subject_id"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-edit-personnel_id" class="form-label">Guru / Pengajar <span class="text-danger">*</span></label>
                                    <select id="input-edit-personnel_id" name="personnel_id" class="form-control" required>
                                        <option value="">Pilih Guru / Pengajar</option>
                                    </select>
                                    <div class="form-help text-danger err err-personnel_id"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-edit-description" class="form-label">Deskripsi</label>
                                    <textarea id="input-edit-description" name="description" class="form-control" placeholder="Deskripsi (opsional)"></textarea>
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
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        
        
        $('#input-edit-subject_id').change(function(){
            const subject_id = $(this).val();
            $('#btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
            $.ajax({
                type: 'GET',
                url: '{{ route("edu.teachers-and-staff") }}',
                data : {
                    param: 'subject_id',
                    value: subject_id
                },
                success: function (response) {
                    let options = '<option value="">Pilih Guru / Pengajar</option>';
                    $.each(response, function(key, personnel) {
                        options += '<option value="'+personnel.id+'">'+personnel.name+'</option>';
                    });
                    $('#input-edit-personnel_id').html(options);
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
                error: function(err){
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
            })
        })
        
        $('#form-edit').on('submit',function(e){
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
                url: '{{ route("edu.schedule.update", ":id") }}'.replace(':id', id),
                success: function (response) {
                    if (response.status == true) {
                        location.reload();
                        Swal.fire('Sukses', response.message, 'success');
                    } else {
                        $.each(response.errors, function(key, value) {
                            $('.err-'+key).text(value[0]);
                        })
                    }
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
                error: function(err){
                    $.each(err.responseJSON.errors, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                    $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                },
            })
        })
    })


    function editSchedule(id) {
        $.ajax({
            type: 'GET',
            url: '{{ route("edu.schedule.edit", ":id") }}'.replace(':id', id),
            success: function(response) {
                $('#input-edit-id').val(response.id);
                $('#input-edit-subject_id').val(response.subject_id);
                $('#input-edit-start_session_time_id').val(response.start_session_time_id);
                $('#input-edit-end_session_time_id').val(response.end_session_time_id);
                $('#input-edit-class_id').val(response.class_id);
                $('#input-edit-day_of_week').val(response.day_of_week);
                $('#input-edit-description').val(response.description);
                $('#input-edit-is_active').prop('checked', response.is_active);
                $('#edit-confirmation-modal').modal('show');

                const subject_id = response.subject_id;
                const personnel_id = response.personnel_id;

                $.ajax({
                    type: 'GET',
                    url: '{{ route("edu.teachers-and-staff") }}',
                    data : {
                        param: 'subject_id',
                        value: subject_id
                    },
                    success: function (response) {
                        let options = '<option value="">Pilih Guru / Pengajar</option>';
                        $.each(response, function(key, personnel) {
                            options += '<option value="'+personnel.id+'">'+personnel.name+'</option>';
                        });
                        $('#input-edit-personnel_id').html(options);

                        $('#input-edit-personnel_id').val(personnel_id);

                        $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                    },
                    error: function(err){
                        $('#btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
                    },
                })

                $('td.active').removeClass('active');
            }
        });
        $('.btn-modal-edit').trigger('click');
    }
</script>
