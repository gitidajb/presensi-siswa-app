<!-- BEGIN: edit Confirmation Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium  text-lg mr-auto">
                        Edit {{ $title }}
                      </h2>
                  </div>
                  <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                      @csrf

                      <h1 class="intro-y text-lg font-medium flex">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap-icon lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
                        <div class="ml-3">
                            Biodata Siswa
                        </div>
                      </h1>
                      <hr>
                    
                      <div class="grid grid-cols-12 gap-x-6 mt-5">
                        <div class="intro-y col-span-12 lg:col-span-4">
                            <div class="p-5">
                                <div class="w-100 h-[290px] flex-none image-fit rounded-md overflow-hidden">
                                    <img src="{{asset('avatar/user.png')}}" id="avatar-preview" class="w-100" alt="">
                                </div>
                            </div>
                            <div>
                                <div>
                                    <label for="input-edit-avatar" class="form-label">Avatar</label>
                                    <input id="input-edit-avatar" name="avatar" type="file" accept="image/*" class="form-control">
                                    <div class="form-help text-danger err err-avatar"></div>
                                </div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-8">
                            <div class="grid grid-cols-12 gap-x-6 mt-5">
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                    <label for="input-edit-full_name" class="form-label">Nama Lengkap</label>
                                    <input id="input-edit-full_name" name="full_name" type="text" class="form-control" placeholder="Nama Lengkap">
                                    <div class="form-help text-danger err err-full_name"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-edit-class_id" class="form-label">Kelas</label>
                                      <select id="input-edit-class_id" name="class_id" class="form-control">
                                          <option value="">Pilih Kelas</option>
                                      </select>
                                      <div class="form-help text-danger err err-class_id"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-edit-student_number" class="form-label">Nomor Induk Siswa</label>
                                      <input id="input-edit-student_number" name="student_number" type="text" class="form-control" placeholder="Nomor Induk Siswa">
                                      <div class="form-help text-danger err err-student_number"></div>
                                  </div>
                              </div>
                            </div>
      
                            <div class="grid grid-cols-12 gap-x-6">
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-edit-place_of_birth" class="form-label">Tempat Lahir</label>
                                      <input id="input-edit-place_of_birth" name="place_of_birth" type="text" class="form-control" placeholder="Tempat Lahir">
                                      <div class="form-help text-danger err err-place_of_birth"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-edit-date_of_birth" class="form-label">Tanggal Lahir</label>
                                      <input id="input-edit-date_of_birth" name="date_of_birth" type="date" class="form-control">
                                      <div class="form-help text-danger err err-date_of_birth"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-edit-gender" class="form-label">Jenis Kelamin</label>
                                      <select id="input-edit-gender" name="gender" class="form-control">
                                          <option value="">Pilih Jenis Kelamin</option>
                                          <option value="L">Laki-Laki</option>
                                          <option value="P">Perempuan</option>
                                      </select>
                                      <div class="form-help text-danger err err-gender"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-edit-phone_number" class="form-label">No. Telepon</label>
                                      <input id="input-edit-phone_number" name="phone_number" type="text" class="form-control" placeholder="No. Telepon">
                                      <div class="form-help text-danger err err-phone_number"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-edit-status" class="form-label">Status</label>
                                      <select id="input-edit-status" name="status" class="form-control">
                                          <option value="">Pilih Status</option>
                                          <option value="Aktif">Aktif</option>
                                          <option value="Mutasi">Mutasi</option>
                                          <option value="Lulus">Lulus</option>
                                      </select>
                                      <div class="form-help text-danger err err-status"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-edit-actived_at" class="form-label">Tahun Masuk</label>
                                      <input id="input-edit-actived_at" name="actived_at" type="date" class="form-control" placeholder="Tahun Masuk">
                                      <div class="form-help text-danger err err-actived_at"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-edit-school_origin" class="form-label">Asal Sekolah</label>
                                      <input id="input-edit-school_origin" name="school_origin" type="text" class="form-control" placeholder="Asal Sekolah">
                                      <div class="form-help text-danger err err-school_origin"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-12">
                                  <div>
                                      <label for="input-edit-address" class="form-label">Alamat</label>
                                      <textarea id="input-edit-address" name="address" type="text" class="form-control" placeholder="Alamat"></textarea>
                                      <div class="form-help text-danger err err-address"></div>
                                  </div>
                              </div>
                            </div>
                        </div>
                      </div>



                      <h1 class="intro-y text-lg font-medium flex">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-icon lucide-users"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                        <div class="ml-3">
                            Biodata Wali
                        </div>
                      </h1>
                      <hr>
                      
                      <div class="grid grid-cols-12 gap-x-6 mt-5">
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-edit-mother_name" class="form-label">Nama Ibu</label>
                                <input id="input-edit-mother_name" name="mother_name" type="text" class="form-control" placeholder="Nama Ibu">
                                <div class="form-help text-danger err err-mother_name"></div>
                            </div>

                            <div>
                                <label for="input-edit-mother_phone_number" class="form-label">No. Telepon Ibu</label>
                                <input id="input-edit-mother_phone_number" name="mother_phone_number" type="text" class="form-control" placeholder="No. Telepon Ibu">
                                <div class="form-help text-danger err err-mother_phone_number"></div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-edit-father_name" class="form-label">Nama Bapak</label>
                                <input id="input-edit-father_name" name="father_name" type="text" class="form-control" placeholder="Nama Bapak">
                                <div class="form-help text-danger err err-father_name"></div>
                            </div>

                            <div>
                                <label for="input-edit-father_phone_number" class="form-label">No. Telepon Bapak</label>
                                <input id="input-edit-father_phone_number" name="father_phone_number" type="text" class="form-control" placeholder="No. Telepon Bapak">
                                <div class="form-help text-danger err err-father_phone_number"></div>
                            </div>
                        </div>
                      </div>

                      <div class="mt-3">
                          <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
                      </div>
                  </form>
              </div>
          </div>
      </div>
  </div>
</div>
<!-- END: edit Confirmation Modal -->

<script>
$(document).ready(function(){
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    $('#input-edit-avatar').on('change', function(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#avatar-preview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    // Submit edit form
    $('#form-edit').on('submit', function(e){
        e.preventDefault();
        $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('.err').text('');

        var id = $(this).attr('data-tw-id');
        $.ajax({
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            cache: false,
            url: '{{ route(\Request::route()->getName()) }}/'+id+'/update',
            success: function(response){
                if(response.status){
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-edit-cancel').click();
                    $('#avatar-preview').attr('src', "{{asset('avatar/user.png')}}");
                } else {
                    $.each(response.data, function(key, value){
                        $('.err-'+key).text(value[0]);
                    });
                }
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
            error: function(err){
                $.each(err.responseJSON.errors, function(key, value){
                    $('.err-'+key).text(value[0]);
                });
                $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            }
        });
    });
});

// Function to open modal and fill data
function editData(id){
    $('#avatar-preview').attr('src', "{{asset('avatar/user.png')}}");
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-edit')[0].reset();
    $('.err').text('');

    // Load class options
    $('#input-edit-class_id').html('<option value=""> -- Pilih Kelas -- </option>');
    $class = $.ajax({
        type: 'GET',
        url: '{{ route("std.classes") }}',
        success: function(response){
            $.each(response, function(key, value){
                $('#input-edit-class_id').append('<option value="'+value.id+'">'+value.name+'</option>');
            });
        }
    });

    

    // Load student data
    $.ajax({
        type: 'GET',
        dataType: 'json',
        url: '{{ route(\Request::route()->getName()) }}/'+id+'/edit',
        success: function(response){
            $('#form-edit').attr('data-tw-id', response.id);
            if ($class) {
                $('#input-edit-class_id').val(response.class_id);
            }
            $('#input-edit-full_name').val(response.full_name);
            $('#input-edit-student_number').val(response.student_number);
            $('#input-edit-place_of_birth').val(response.place_of_birth);
            $('#input-edit-date_of_birth').val(response.date_of_birth);
            $('#input-edit-address').val(response.address);
            $('#input-edit-gender').val(response.gender);
            $('#input-edit-phone_number').val(response.phone_number);
            $('#input-edit-mother_name').val(response.mother_name);
            $('#input-edit-mother_phone_number').val(response.mother_phone_number);
            $('#input-edit-father_name').val(response.father_name);
            $('#input-edit-father_phone_number').val(response.father_phone_number);
            $('#input-edit-status').val(response.status);
            $('#input-edit-school_origin').val(response.school_origin);
            
            if (response.status == 'Aktif') {
                $('#input-edit-actived_at').val(response.actived_at.split(' ')[0]);
            }
            if (response.status == 'Mutasi') {
                $('#input-edit-actived_at').val(response.mutated_at.split(' ')[0]);
            }
            if (response.status == 'Lulus') {
                $('#input-edit-actived_at').val(response.graduated_at.split(' ')[0]);
            }
            if (response.status == 'Non Aktif') {
                $('#input-edit-actived_at').val(response.inactived_at.split(' ')[0]);
            }


            $('#avatar-preview').attr('src', '{{asset("storage")}}/'+response.avatar);

            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        }
    });

    $('#edit-confirmation-modal').modal('show');
}
</script>
