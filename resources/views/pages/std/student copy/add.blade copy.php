<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium  text-lg mr-auto">
                        Tambah {{ ucfirst(segments()) }}
                      </h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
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
                                    <label for="input-add-avatar" class="form-label">Avatar</label>
                                    <input id="input-add-avatar" name="avatar" type="file" accept="image/*" class="form-control">
                                    <div class="form-help text-danger err err-avatar"></div>
                                </div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-8">
                            <div class="grid grid-cols-12 gap-x-6 mt-5">
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                    <label for="input-add-full_name" class="form-label">Nama Lengkap</label>
                                    <input id="input-add-full_name" name="full_name" type="text" class="form-control" placeholder="Nama Lengkap">
                                    <div class="form-help text-danger err err-full_name"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-add-class_id" class="form-label">Kelas</label>
                                      <select id="input-add-class_id" name="class_id" class="form-control">
                                          <option value="">Pilih Kelas</option>
                                      </select>
                                      <div class="form-help text-danger err err-class_id"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-add-student_number" class="form-label">Nomor Induk Siswa</label>
                                      <input id="input-add-student_number" name="student_number" type="text" class="form-control" placeholder="Nomor Induk Siswa">
                                      <div class="form-help text-danger err err-student_number"></div>
                                  </div>
                              </div>
                            </div>
      
                            <div class="grid grid-cols-12 gap-x-6">
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-add-place_of_birth" class="form-label">Tempat Lahir</label>
                                      <input id="input-add-place_of_birth" name="place_of_birth" type="text" class="form-control" placeholder="Tempat Lahir">
                                      <div class="form-help text-danger err err-place_of_birth"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-add-date_of_birth" class="form-label">Tanggal Lahir</label>
                                      <input id="input-add-date_of_birth" name="date_of_birth" type="date" class="form-control">
                                      <div class="form-help text-danger err err-date_of_birth"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-add-gender" class="form-label">Jenis Kelamin</label>
                                      <select id="input-add-gender" name="gender" class="form-control">
                                          <option value="">Pilih Jenis Kelamin</option>
                                          <option value="L">Laki-Laki</option>
                                          <option value="P">Perempuan</option>
                                      </select>
                                      <div class="form-help text-danger err err-gender"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-add-phone_number" class="form-label">No. Telepon / Wa</label>
                                      <input id="input-add-phone_number" name="phone_number" type="text" class="form-control" placeholder="No. Telepon / Wa">
                                      <div class="form-help text-danger err err-phone_number"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-4">
                                  <div>
                                      <label for="input-add-status" class="form-label">Status</label>
                                      <select id="input-add-status" name="status" class="form-control">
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
                                      <label for="input-add-actived_at" class="form-label">Tahun Masuk</label>
                                      <input id="input-add-actived_at" name="actived_at" type="date" class="form-control" placeholder="Tahun Masuk">
                                      <div class="form-help text-danger err err-actived_at"></div>
                                  </div>
                              </div>
                              <div class="intro-y col-span-12 lg:col-span-6">
                                  <div>
                                      <label for="input-add-school_origin" class="form-label">Asal Sekolah</label>
                                      <input id="input-add-school_origin" name="school_origin" type="text" class="form-control" placeholder="Asal Sekolah">
                                      <div class="form-help text-danger err err-school_origin"></div>
                                  </div>
                              </div>
                            </div>


                            <div class="grid grid-cols-12 gap-x-6">
                              <div class="intro-y col-span-12 lg:col-span-12">
                                  <div>
                                      <label for="input-add-address" class="form-label">Alamat</label>
                                      <textarea id="input-add-address" name="address" class="form-control" placeholder="Alamat"></textarea>
                                      <div class="form-help text-danger err err-address"></div>
                                  </div>
                              </div>
                            </div>
                        </div>
                      </div>

                      <h1 class="intro-y text-lg font-medium mt-10 flex">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-icon lucide-users"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                        <div class="ml-3">
                            Biodata Wali
                        </div>
                      </h1>
                      <hr>

                      <div class="grid grid-cols-12 gap-x-6 mt-5">
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-add-mother_name" class="form-label">Nama Ibu</label>
                                <input id="input-add-mother_name" name="mother_name" type="text" class="form-control" placeholder="Nama Ibu">
                                <div class="form-help text-danger err err-mother_name"></div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-add-mother_phone_number" class="form-label">No. Telepon / Wa Ibu</label>
                                <input id="input-add-mother_phone_number" name="mother_phone_number" type="text" class="form-control" placeholder="No. Telepon / Wa Ibu">
                                <div class="form-help text-danger err err-mother_phone_number"></div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-add-father_name" class="form-label">Nama Bapak</label>
                                <input id="input-add-father_name" name="father_name" type="text" class="form-control" placeholder="Nama Bapak">
                                <div class="form-help text-danger err err-father_name"></div>
                            </div>
                        </div>
                        <div class="intro-y col-span-12 lg:col-span-6">
                            <div>
                                <label for="input-add-father_phone_number" class="form-label">No. Telepon / Wa Bapak</label>
                                <input id="input-add-father_phone_number" name="father_phone_number" type="text" class="form-control" placeholder="No. Telepon / Wa Bapak">
                                <div class="form-help text-danger err err-father_phone_number"></div>
                            </div>
                        </div>
                      </div>

                      <div class="mt-5">
                          <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-add" class="btn btn-add btn-custom-warning w-24">Simpan</button>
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
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      }
    });
    
    $('#form-add').on('submit',function(e){
      e.preventDefault();
      $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      $.ajax({
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,  
        cache: false,
        url: '{{ url(\Request::route()->getName()) }}',
        success: function (response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
          } else {
            $.each(response.errors, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error: function(err){
          $.each(err.responseJSON.errors, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

    // Avatar preview
    $('#input-add-avatar').change(function(e) {
      var reader = new FileReader();
      reader.onload = function(e) {
        $('#avatar-preview').attr('src', e.target.result);
      }
      reader.readAsDataURL(this.files[0]);
    });
  })

  function add(){
    $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-add')[0].reset();
    $('.err').text('');
    $('#avatar-preview').attr('src', '{{asset("avatar/user.png")}}');

    $('#input-add-class_id').html('<option value=""> -- Pilih Kelas -- </option>');
    $.ajax({
      type: 'GET',
      url: '{{ route("std.classes") }}',
      success: function (response) {
        $.each(response, function(key, value) {
          $('#input-add-class_id').append('<option value="'+value.id+'">'+value.name+'</option>');
        })
        $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
      },
    })
  }
</script>