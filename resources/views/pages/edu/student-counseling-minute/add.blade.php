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
                            <label for="input-add-student_violation_id" class="form-label">Pelanggaran Terkait</label>
                            <select id="input-add-student_violation_id" name="student_violation_id" class="form-control">
                                <option value="">Pilih Pelanggaran Terkait</option>
                                @foreach($violations as $o)
                                <option value="{{ $o->id }}">{{ optional($o->student)->name }} - {{ optional($o->category)->name }} ({{ \Carbon\Carbon::parse($o->occurred_at)->format('d/m/Y') }})</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-student_violation_id"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-document_number" class="form-label">Nomor Berita Acara <span class="text-danger">*</span></label>
                            <input id="input-add-document_number" name="document_number" type="text" class="form-control">
                            <div class="form-help text-danger err err-document_number"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-session_at" class="form-label">Waktu Pembinaan <span class="text-danger">*</span></label>
                            <input id="input-add-session_at" name="session_at" type="datetime-local" class="form-control">
                            <div class="form-help text-danger err err-session_at"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-pdf_template_code" class="form-label">Kode Template PDF</label>
                            <input id="input-add-pdf_template_code" name="pdf_template_code" type="text" class="form-control">
                            <div class="form-help text-danger err err-pdf_template_code"></div>
                        </div>
                        <div class="col-span-12 lg:col-span-6">
                            <label for="input-add-status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select id="input-add-status" name="status" class="form-control">
                                <option value="scheduled">Scheduled</option>
                                <option value="in_progress">In progress</option>
                                <option value="completed" selected>Completed</option>
                                <option value="escalated">Escalated</option>
                            </select>
                            <div class="form-help text-danger err err-status"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-problem_description" class="form-label">Deskripsi / Kronologi Masalah</label>
                            <textarea id="input-add-problem_description" name="problem_description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-problem_description"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-counseling_result" class="form-label">Hasil Konseling</label>
                            <textarea id="input-add-counseling_result" name="counseling_result" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-counseling_result"></div>
                        </div>
                        <div class="col-span-12">
                            <label for="input-add-action_agreement" class="form-label">Kesepakatan / Tindak Lanjut</label>
                            <textarea id="input-add-action_agreement" name="action_agreement" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-action_agreement"></div>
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
