<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
      <div class="modal-content">
          <div class="intro-y box">
              <div id="input" class="p-5">
                  <div class="flex flex-col sm:flex-row items-center pb-5">
                      <h2 class="font-medium text-base mr-auto">
                        Tambah {{ ucfirst(segments()) }}
                      </h2>
                  </div>
                  <form action="" id="form-add" enctype="multipart/form-data" method="post">
                      @csrf
                      <div class="preview">
                        <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-student_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                            <select id="input-add-student_id" name="student_id" class="form-control">
                                <option value="">Pilih Siswa</option>
                                @foreach($students as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}{{ $o->nisn ? ' - '.$o->nisn : '' }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-student_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-category_id" class="form-label">Kategori Pelanggaran <span class="text-danger">*</span></label>
                            <select id="input-add-category_id" name="category_id" class="form-control">
                                <option value="">Pilih Kategori Pelanggaran</option>
                                @foreach($categories as $o)
                                <option value="{{ $o->id }}">{{ $o->name }} ({{ $o->point }} poin)</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-category_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-academic_year_id" class="form-label">Tahun Akademik</label>
                            <select id="input-add-academic_year_id" name="academic_year_id" class="form-control">
                                <option value="">Pilih Tahun Akademik</option>
                                @foreach($academicYears as $o)
                                <option value="{{ $o->id }}" {{ ($o->status ?? null) === 'Active' ? 'selected' : '' }}>{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-academic_year_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-semester_id" class="form-label">Semester</label>
                            <select id="input-add-semester_id" name="semester_id" class="form-control">
                                <option value="">Pilih Semester</option>
                                @foreach($semesters as $o)
                                <option value="{{ $o->id }}" {{ ($o->status ?? null) === 'Active' ? 'selected' : '' }}>{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-semester_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-occurred_at" class="form-label">Waktu Kejadian <span class="text-danger">*</span></label>
                            <input id="input-add-occurred_at" name="occurred_at" type="datetime-local" class="form-control">
                            <div class="form-help text-danger err err-occurred_at"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-description" class="form-label">Deskripsi</label>
                            <textarea id="input-add-description" name="description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-description"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-action_taken" class="form-label">Tindakan</label>
                            <textarea id="input-add-action_taken" name="action_taken" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-action_taken"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-evidence" class="form-label">Bukti (jpg/png/webp/pdf, maks 5MB; foto otomatis dikompres)</label>
                            <input id="input-add-evidence" name="evidence" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control">
                            <div class="form-help text-danger err err-evidence"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-reporter_note" class="form-label">Catatan Pelapor</label>
                            <input id="input-add-reporter_note" name="reporter_note" type="text" class="form-control">
                            <div class="form-help text-danger err err-reporter_note"></div>
                        </div>
                        </div>

                        <div class="mt-4">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" data-tw-id="" id="btn-add" class="btn btn-add btn-custom-warning w-24"> Simpan </button>
                        </div>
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

    // Siswa: dropdown dengan pencarian (nama / NISN)
    $('#input-add-student_id').select2({
      placeholder: 'Pilih Siswa',
      allowClear: true,
      width: '100%'
    });

    $('#form-add').on('submit',function(e){
      e.preventDefault();
      $('[name=_token]').val('{{ csrf_token() }}');
      $('#btn-add').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
      $('.err').text('');
      $.ajax({
        type: 'POST',
        data:  new FormData(this),
        processData: false,
        contentType: false,
        cache: false,
        url: '{{ route($route) }}',
        success: function (response) {
          if (response.status == true) {
            $('#datatable').DataTable().ajax.reload();
            $('#btn-add-cancel').click();
          } else {
            $.each(response.errors ?? {}, function(key, value) {
              $('.err-'+key).text(value[0]);
            })
          }
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
        error : function(err){
          $.each(err.responseJSON?.errors ?? {}, function(key, value) {
            $('.err-'+key).text(value[0]);
          })
          $('#btn-add').removeClass('btn-light').addClass('btn-custom-warning').text('Simpan');
        },
      })
    })
  })

  function add(){
    $('#form-add')[0].reset();
    $('.err').text('');
  }
</script>