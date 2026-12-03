<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-lg mr-auto">
                        Tambah Siswa
                      </h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf

                      <!-- BEGIN: Nav Tabs -->
                      <ul class="nav nav-link-tabs flex-col sm:flex-row flex-wrap border-b border-slate-200/60 dark:border-darkmode-400" role="tablist">
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 active font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-biodata" type="button" role="tab" aria-selected="true">
                                  <i class="fa fa-user mr-2"></i> Biodata Utama
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-address" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-map-marker mr-2"></i> Alamat
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-guardian" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-users mr-2"></i> Orang Tua / Wali
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-previous-school" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-school mr-2"></i> Sekolah Asal
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-document" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-file-alt mr-2"></i> Dokumen
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-measurement" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-ruler mr-2"></i> Pengukuran & Jarak
                              </button>
                          </li>
                          <li class="nav-item flex-initial" role="presentation">
                              <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#add-tab-admission" type="button" role="tab" aria-selected="false">
                                  <i class="fa fa-info-circle mr-2"></i> Pendaftaran
                              </button>
                          </li>
                      </ul>
                      <!-- END: Nav Tabs -->

                      <!-- BEGIN: Tab Content -->
                      <div class="tab-content mt-5">
                          <!-- TAB 1: Biodata Utama (std_students) -->
                          <div id="add-tab-biodata" class="tab-pane active" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                <div class="intro-y col-span-12 lg:col-span-4">
                                    <div class="p-5">
                                        <div class="w-100 h-[290px] flex-none image-fit rounded-md overflow-hidden">
                                            <img src="{{asset('avatar/user.png')}}" id="avatar-preview" class="w-100" alt="">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="input-add-avatar" class="form-label">Avatar</label>
                                        <input id="input-add-avatar" name="avatar" type="file" accept="image/*" class="form-control">
                                        <div class="form-help text-danger err err-avatar"></div>
                                    </div>
                                </div>
                                <div class="intro-y col-span-12 lg:col-span-8">
                                    <div class="grid grid-cols-12 gap-x-6">
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-name" class="form-label">Nama Lengkap</label>
                                          <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Nama Lengkap">
                                          <div class="form-help text-danger err err-name"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-class_id" class="form-label">Kelas</label>
                                          <select id="input-add-class_id" name="class_id" class="form-control">
                                              <option value="">Pilih Kelas</option>
                                          </select>
                                          <div class="form-help text-danger err err-class_id"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-gender" class="form-label">Jenis Kelamin</label>
                                          <select id="input-add-gender" name="gender" class="form-control">
                                              <option value="L">Laki-Laki</option>
                                              <option value="P">Perempuan</option>
                                          </select>
                                          <div class="form-help text-danger err err-gender"></div>
                                      </div>
                                    </div>
              
                                    <div class="grid grid-cols-12 gap-x-6 mt-4">
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-nisn" class="form-label">NISN</label>
                                          <input id="input-add-nisn" name="nisn" type="text" class="form-control" placeholder="NISN">
                                          <div class="form-help text-danger err err-nisn"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-nik" class="form-label">NIK</label>
                                          <input id="input-add-nik" name="nik" type="text" class="form-control" placeholder="NIK">
                                          <div class="form-help text-danger err err-nik"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-nipd" class="form-label">NIPD</label>
                                          <input id="input-add-nipd" name="nipd" type="text" class="form-control" placeholder="NIPD">
                                          <div class="form-help text-danger err err-nipd"></div>
                                      </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-x-6 mt-4">
                                      <div class="intro-y col-span-12 lg:col-span-6">
                                          <label for="input-add-birth_place" class="form-label">Tempat Lahir</label>
                                          <input id="input-add-birth_place" name="birth_place" type="text" class="form-control" placeholder="Tempat Lahir">
                                          <div class="form-help text-danger err err-birth_place"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-6">
                                          <label for="input-add-birth_date" class="form-label">Tanggal Lahir</label>
                                          <input id="input-add-birth_date" name="birth_date" type="date" class="form-control">
                                          <div class="form-help text-danger err err-birth_date"></div>
                                      </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-x-6 mt-4">
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-religion" class="form-label">Agama</label>
                                          <input id="input-add-religion" name="religion" type="text" class="form-control" placeholder="Agama">
                                          <div class="form-help text-danger err err-religion"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-phone" class="form-label">No. Telepon</label>
                                          <input id="input-add-phone" name="phone" type="text" class="form-control" placeholder="No. Telepon">
                                          <div class="form-help text-danger err err-phone"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-4">
                                          <label for="input-add-mobile" class="form-label">No. Handphone / WA</label>
                                          <input id="input-add-mobile" name="mobile" type="text" class="form-control" placeholder="No. HP">
                                          <div class="form-help text-danger err err-mobile"></div>
                                      </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-x-6 mt-4">
                                      <div class="intro-y col-span-12 lg:col-span-6">
                                          <label for="input-add-email" class="form-label">Email</label>
                                          <input id="input-add-email" name="email" type="email" class="form-control" placeholder="Email">
                                          <div class="form-help text-danger err err-email"></div>
                                      </div>
                                      <div class="intro-y col-span-12 lg:col-span-6">
                                          <label for="input-add-status" class="form-label">Status Siswa</label>
                                          <select id="input-add-status" name="status" class="form-control">
                                              <option value="Aktif">Aktif</option>
                                              <option value="Non Aktif">Non Aktif</option>
                                              <option value="Mutasi">Mutasi</option>
                                              <option value="Lulus">Lulus</option>
                                          </select>
                                          <div class="form-help text-danger err err-status"></div>
                                      </div>
                                    </div>
                                </div>
                              </div>
                          </div>

                          <!-- TAB 2: StudentAddress (std_student_addresses) -->
                          <div id="add-tab-address" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                  <div class="col-span-12 lg:col-span-12 mb-4">
                                      <label for="input-add-address-detail" class="form-label">Alamat Jalan</label>
                                      <textarea id="input-add-address-detail" name="address[address]" class="form-control" placeholder="Nama jalan, nomor rumah, dll"></textarea>
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">RT</label>
                                      <input type="text" name="address[rt]" class="form-control" placeholder="RT">
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">RW</label>
                                      <input type="text" name="address[rw]" class="form-control" placeholder="RW">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-4">
                                      <label class="form-label">Dusun / Kampung</label>
                                      <input type="text" name="address[hamlet]" class="form-control" placeholder="Dusun">
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">Desa / Kelurahan</label>
                                      <input type="text" name="address[village]" class="form-control" placeholder="Kelurahan">
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">Kecamatan</label>
                                      <input type="text" name="address[district]" class="form-control" placeholder="Kecamatan">
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">Kabupaten / Kota</label>
                                      <input type="text" name="address[regency]" class="form-control" placeholder="Kabupaten/Kota">
                                  </div>
                                  <div class="col-span-12 lg:col-span-3 mb-4">
                                      <label class="form-label">Provinsi</label>
                                      <input type="text" name="address[province]" class="form-control" placeholder="Provinsi">
                                  </div>
                              </div>
                          </div>

                          <!-- TAB 3: StudentGuardian (std_student_guardians - Ayah & Ibu) -->
                          <div id="add-tab-guardian" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                <!-- Data Ayah -->
                                <div class="intro-y col-span-12 lg:col-span-6 border-r pr-4">
                                    <h3 class="font-bold text-base mb-3">Data Ayah Kandung</h3>
                                    <input type="hidden" name="guardian[father][relationship]" value="father">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Ayah</label>
                                        <input type="text" name="guardian[father][name]" class="form-control" placeholder="Nama Ayah">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">NIK Ayah</label>
                                        <input type="text" name="guardian[father][nik]" class="form-control" placeholder="NIK Ayah">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tahun Lahir</label>
                                        <input type="number" name="guardian[father][birth_year]" class="form-control" placeholder="Contoh: 1980">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Pendidikan</label>
                                        <input type="text" name="guardian[father][education]" class="form-control" placeholder="Pendidikan Terakhir">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Pekerjaan</label>
                                        <input type="text" name="guardian[father][occupation]" class="form-control" placeholder="Pekerjaan">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Penghasilan</label>
                                        <input type="text" name="guardian[father][income]" class="form-control" placeholder="Kisaran Penghasilan">
                                    </div>
                                </div>
                                <!-- Data Ibu -->
                                <div class="intro-y col-span-12 lg:col-span-6 pl-4">
                                    <h3 class="font-bold text-base mb-3">Data Ibu Kandung</h3>
                                    <input type="hidden" name="guardian[mother][relationship]" value="mother">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Ibu</label>
                                        <input type="text" name="guardian[mother][name]" class="form-control" placeholder="Nama Ibu">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">NIK Ibu</label>
                                        <input type="text" name="guardian[mother][nik]" class="form-control" placeholder="NIK Ibu">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tahun Lahir</label>
                                        <input type="number" name="guardian[mother][birth_year]" class="form-control" placeholder="Contoh: 1985">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Pendidikan</label>
                                        <input type="text" name="guardian[mother][education]" class="form-control" placeholder="Pendidikan Terakhir">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Pekerjaan</label>
                                        <input type="text" name="guardian[mother][occupation]" class="form-control" placeholder="Pekerjaan">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Penghasilan</label>
                                        <input type="text" name="guardian[mother][income]" class="form-control" placeholder="Kisaran Penghasilan">
                                    </div>
                                </div>
                              </div>
                          </div>

                          <!-- TAB 4: StudentPreviousSchool (std_student_previous_schools) -->
                          <div id="add-tab-previous-school" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Nama Sekolah Asal</label>
                                      <input type="text" name="previous_school[name]" class="form-control" placeholder="Nama Sekolah Asal">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Jenjang Sekolah Asal</label>
                                      <input type="text" name="previous_school[level]" class="form-control" placeholder="Contoh: SMP / MTs">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Tahun Lulus</label>
                                      <input type="number" name="previous_school[graduation_year]" class="form-control" placeholder="Tahun Lulus">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Alamat Sekolah Asal</label>
                                      <textarea name="previous_school[address]" class="form-control" placeholder="Alamat Sekolah Asal"></textarea>
                                  </div>
                              </div>
                          </div>

                          <!-- TAB 5: StudentDocument (std_student_documents) -->
                          <div id="add-tab-document" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Jenis Dokumen</label>
                                      <input type="text" name="document[document_type]" class="form-control" placeholder="Contoh: Ijazah / Akta">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Nomor Dokumen</label>
                                      <input type="text" name="document[document_number]" class="form-control" placeholder="Nomor Dokumen">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">File Dokumen</label>
                                      <input type="file" name="document[file_path]" class="form-control">
                                  </div>
                              </div>
                          </div>

                          <!-- TAB 6: StudentMeasurement (std_student_measurements) -->
                          <div id="add-tab-measurement" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                  <div class="col-span-12 lg:col-span-4 mb-3">
                                      <label class="form-label">Tinggi Badan (cm)</label>
                                      <input type="number" step="0.01" name="measurement[height_cm]" class="form-control" placeholder="Contoh: 160.5">
                                  </div>
                                  <div class="col-span-12 lg:col-span-4 mb-3">
                                      <label class="form-label">Berat Badan (kg)</label>
                                      <input type="number" step="0.01" name="measurement[weight_kg]" class="form-control" placeholder="Contoh: 50">
                                  </div>
                                  <div class="col-span-12 lg:col-span-4 mb-3">
                                      <label class="form-label">Lingkar Kepala (cm)</label>
                                      <input type="number" step="0.01" name="measurement[head_circumference_cm]" class="form-control" placeholder="Contoh: 55">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Jarak ke Sekolah</label>
                                      <input type="text" name="measurement[distance_to_school]" class="form-control" placeholder="Contoh: 2 KM">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Waktu Tempuh</label>
                                      <input type="text" name="measurement[travel_time]" class="form-control" placeholder="Contoh: 15 Menit">
                                  </div>
                              </div>
                          </div>

                          <!-- TAB 7: StudentAdmissionDetail (std_student_admission_details) -->
                          <div id="add-tab-admission" class="tab-pane" role="tabpanel">
                              <div class="grid grid-cols-12 gap-x-6 mt-5">
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Pilihan Program Studi 1</label>
                                      <input type="text" name="admission[study_program_choice_1]" class="form-control" placeholder="Pilihan 1">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Pilihan Program Studi 2</label>
                                      <input type="text" name="admission[study_program_choice_2]" class="form-control" placeholder="Pilihan 2">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Tanggal Pendaftaran</label>
                                      <input type="date" name="admission[registration_date]" class="form-control">
                                  </div>
                                  <div class="col-span-12 lg:col-span-6 mb-3">
                                      <label class="form-label">Nama Panitia</label>
                                      <input type="text" name="admission[committee_name]" class="form-control" placeholder="Nama Panitia">
                                  </div>
                              </div>
                          </div>
                      </div>
                      <!-- END: Tab Content -->

                      <div class="mt-8 border-t border-slate-200/60 pt-4 flex justify-end">
                          <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                          <button type="submit" id="btn-add" class="btn btn-custom-warning w-24">Simpan</button>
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
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });
    
    $('#form-add').on('submit', function(e){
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
          if(err.responseJSON && err.responseJSON.errors) {
            $.each(err.responseJSON.errors, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        }
      })
    })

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
      }
    })
  }
</script>