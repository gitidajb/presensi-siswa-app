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
                            <label for="input-add-sp_rule_id" class="form-label">Aturan SP <span class="text-danger">*</span></label>
                            <select id="input-add-sp_rule_id" name="sp_rule_id" class="form-control">
                                <option value="">Pilih Aturan SP</option>
                                @foreach($spRules as $o)
                                <option value="{{ $o->id }}">{{ 'SP'.$o->sp_level }} - {{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-sp_rule_id"></div>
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
                            <label for="input-add-letter_number" class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                            <input id="input-add-letter_number" name="letter_number" type="text" class="form-control">
                            <div class="form-help text-danger err err-letter_number"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-issued_at" class="form-label">Tanggal Terbit <span class="text-danger">*</span></label>
                            <input id="input-add-issued_at" name="issued_at" type="date" class="form-control">
                            <div class="form-help text-danger err err-issued_at"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select id="input-add-status" name="status" class="form-control">
                                <option value="draft" selected>Draft</option>
                                <option value="published">Published</option>
                                <option value="acknowledged">Acknowledged</option>
                                <option value="revoked">Revoked</option>
                            </select>
                            <div class="form-help text-danger err err-status"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-document" class="form-label">Dokumen (pdf, maks 5MB)</label>
                            <input id="input-add-document" name="document" type="file" class="form-control">
                            <div class="form-help text-danger err err-document"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-reason_description" class="form-label">Alasan / Akumulasi Poin</label>
                            <textarea id="input-add-reason_description" name="reason_description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-reason_description"></div>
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
