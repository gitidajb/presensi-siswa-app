<!-- BEGIN: Modal Add -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="flex flex-col sm:flex-row items-center pb-5">
                        <h2 class="font-medium text-lg mr-auto">
                            Tambah {{ $title }}
                        </h2>
                    </div>
                    <form action="{{ route($route.'.store') }}" id="form-add" enctype="multipart/form-data" method="post">
                        <div class="form-help text-danger err err-general mb-3"></div>
                        @csrf

                        <h1 class="intro-y text-lg font-medium flex">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                            <div class="ml-3">
                                Biodata Pegawai
                            </div>
                        </h1>
                        <hr>

                        <div class="grid grid-cols-12 gap-x-6 mt-5">
                            <div class="intro-y col-span-12 lg:col-span-4">
                                <div class="p-5">
                                    <div class="w-100 h-[290px] flex-none image-fit rounded-md overflow-hidden">
                                        <img src="{{asset('avatar/user.png')}}" id="avatar-preview-add" class="w-100" alt="">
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
                                    <div class="intro-y col-span-12 lg:col-span-6">
                                        <div>
                                            <label for="input-add-nip" class="form-label">NIP</label>
                                            <input id="input-add-nip" name="nip" type="text" class="form-control" placeholder="Nomor Induk Pegawai">
                                            <div class="form-help text-danger err err-nip"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-6">
                                        <div>
                                            <label for="input-add-name" class="form-label">Nama Lengkap</label>
                                            <input id="input-add-name" name="name" type="text" class="form-control" placeholder="Nama Lengkap">
                                            <div class="form-help text-danger err err-name"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-12 gap-x-6">
                                    <div class="intro-y col-span-12 lg:col-span-6">
                                        <div>
                                            <label for="input-add-email" class="form-label">Email</label>
                                            <input id="input-add-email" name="email" type="email" class="form-control" placeholder="Email">
                                            <div class="form-help text-danger err err-email"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-6">
                                        <div>
                                            <label for="input-add-phone_number" class="form-label">No. Telepon / WA</label>
                                            <input id="input-add-phone_number" name="phone_number" type="text" class="form-control" placeholder="No. Telepon / WA">
                                            <div class="form-help text-danger err err-phone_number"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-gender" class="form-label">Jenis Kelamin</label>
                                            <select id="input-add-gender" name="gender" class="form-control">
                                                <option value="">Pilih Jenis Kelamin</option>
                                                <option value="L">Laki-laki</option>
                                                <option value="P">Perempuan</option>
                                            </select>
                                            <div class="form-help text-danger err err-gender"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-birth_place" class="form-label">Tempat Lahir</label>
                                            <input id="input-add-birth_place" name="birth_place" type="text" class="form-control" placeholder="Tempat Lahir">
                                            <div class="form-help text-danger err err-birth_place"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-birth_date" class="form-label">Tanggal Lahir</label>
                                            <input id="input-add-birth_date" name="birth_date" type="date" class="form-control">
                                            <div class="form-help text-danger err err-birth_date"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-12 gap-x-6">
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-hire_date" class="form-label">Tanggal Masuk</label>
                                            <input id="input-add-hire_date" name="hire_date" type="date" class="form-control">
                                            <div class="form-help text-danger err err-hire_date"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-status" class="form-label">Status</label>
                                            <select id="input-add-status" name="status" class="form-control">
                                                <option value="">Pilih Status</option>
                                                <option value="active">Aktif</option>
                                                <option value="on leave">Cuti</option>
                                                <option value="left">Keluar</option>
                                                <option value="retired">Pensiun</option>
                                            </select>
                                            <div class="form-help text-danger err err-status"></div>
                                        </div>
                                    </div>
                                    <div class="intro-y col-span-12 lg:col-span-4">
                                        <div>
                                            <label for="input-add-division" class="form-label">Divisi</label>
                                            <select id="input-add-division" name="division[]" class="form-control select2" multiple="multiple" data-placeholder="Pilih Divisi">
                                                                                                @foreach($divisions as $division)
                                                    <option value="{{ $division->id }}">{{ $division->name }}</option>
                                                @endforeach
                                            </select>
                                            <div class="form-help text-danger err err-division"></div>
                                        </div>
                                    </div>

                                    <div class="intro-y col-span-12">
                                        {{-- Subjects --}}
                                        <div>
                                            <label for="input-add-subjects" class="form-label">Mapel</label>
                                            <select id="input-add-subjects" name="subjects[]" class="form-control select2" multiple="multiple" data-placeholder="Pilih Mapel">
                                                                                                @foreach($subjects as $subject)
                                                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                                @endforeach
                                            </select>
                                            <div class="form-help text-danger err err-subjects"></div>
                                        </div>
                                    </div>

                                </div>

                                <div class="grid grid-cols-12 gap-x-6">
                                    <div class="intro-y col-span-12">
                                        <div>
                                            <label for="input-add-address" class="form-label">Alamat</label>
                                            <textarea id="input-add-address" name="address" class="form-control" placeholder="Alamat"></textarea>
                                            <div class="form-help text-danger err err-address"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @include($viewDir . '_account', ['p' => 'add'])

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
    // Tampilkan error validasi di bawah field. Key array seperti "division.0" dipetakan ke field "division".
  function personnelShowErrors(form, errors, message) {
    var $form = $(form), found = false;
    $.each(errors || {}, function (key, value) {
      var base = String(key).split('.')[0];
      var $el = $form.find('.err-' + base).first();
      if (!$el.length) { $el = $form.find('.err-general').first(); }
      if (!$el.text()) { $el.text(value[0]); }
      found = true;
    });
    if (!found && message) { $form.find('.err-general').first().text(message); }
    var first = $form.find('.err').filter(function () { return $.trim($(this).text()) !== ''; }).get(0);
    if (first && first.scrollIntoView) { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  }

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
        url: $(this).attr('action'),
        success: function (response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
          } else {
            personnelShowErrors('#form-add', response.errors, response.message);
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error: function(err){
          var json = err.responseJSON || {};
          personnelShowErrors('#form-add', json.errors, json.message || 'Terjadi kesalahan, coba lagi.');
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })

    $('.select2').select2({ width: '100%' });

    $('#input-add-avatar').on('change', function () {
        const file = this.files[0];
        const reader = new FileReader();
        reader.onload = function (event) {
            $('#avatar-preview-add').attr('src', event.target.result);
        };
        reader.readAsDataURL(file);
    });
  })

  function add(){
    $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
    $('#form-add')[0].reset();
    $('.err').text('');
    $('#avatar-preview-add').attr('src', '{{asset("avatar/user.png")}}');
    $('#input-add-division, #input-add-subjects').val(null).trigger('change');
    if (window.personnelAccount_add) { window.personnelAccount_add(null); }
    $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
  }
</script>