    <!-- BEGIN: edit Confirmation Modal -->
    <div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg">
          <div class="modal-content">
              <div class="intro-y box">
                  <div id="input" class="p-5">
                      <div class="flex flex-col sm:flex-row items-center pb-5">
                          <h2 class="font-medium text-base mr-auto">
                            Edit {{ ucfirst(segments()) }}
                          </h2>
                      </div>
                      <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                          @csrf
                          <div class="grid grid-cols-12 gap-4">
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-student_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                            <select id="input-edit-student_id" name="student_id" class="form-control">
                                <option value="">Pilih Siswa</option>
                                @foreach($students as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}{{ $o->nisn ? ' - '.$o->nisn : '' }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-student_id"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-sp_rule_id" class="form-label">Aturan SP <span class="text-danger">*</span></label>
                            <select id="input-edit-sp_rule_id" name="sp_rule_id" class="form-control">
                                <option value="">Pilih Aturan SP</option>
                                @foreach($spRules as $o)
                                <option value="{{ $o->id }}">{{ 'SP'.$o->sp_level }} - {{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-sp_rule_id"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-academic_year_id" class="form-label">Tahun Akademik</label>
                            <select id="input-edit-academic_year_id" name="academic_year_id" class="form-control">
                                <option value="">Pilih Tahun Akademik</option>
                                @foreach($academicYears as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-academic_year_id"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-semester_id" class="form-label">Semester</label>
                            <select id="input-edit-semester_id" name="semester_id" class="form-control">
                                <option value="">Pilih Semester</option>
                                @foreach($semesters as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-help text-danger err err-semester_id"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-letter_number" class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                            <input id="input-edit-letter_number" name="letter_number" type="text" class="form-control">
                            <div class="form-help text-danger err err-letter_number"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-issued_at" class="form-label">Tanggal Terbit <span class="text-danger">*</span></label>
                            <input id="input-edit-issued_at" name="issued_at" type="date" class="form-control">
                            <div class="form-help text-danger err err-issued_at"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select id="input-edit-status" name="status" class="form-control">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="acknowledged">Acknowledged</option>
                                <option value="revoked">Revoked</option>
                            </select>
                            <div class="form-help text-danger err err-status"></div>
                        </div>
                          <div class="col-span-12 lg:col-span-6">
                            <label for="input-edit-document" class="form-label">Dokumen (pdf, maks 5MB)</label>
                            <input id="input-edit-document" name="document" type="file" class="form-control">
                            <div class="form-help text-danger err err-document"></div>
                        </div>
                          <div class="col-span-12">
                            <label for="input-edit-reason_description" class="form-label">Alasan / Akumulasi Poin</label>
                            <textarea id="input-edit-reason_description" name="reason_description" rows="3" class="form-control"></textarea>
                            <div class="form-help text-danger err err-reason_description"></div>
                        </div>
                          </div>

                          <div class="mt-4">
                              <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                              <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>
  </div>
  <script>
    $(document).ready(function(){
      $.ajaxSetup({
          headers: {
              'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
      });

      $('#form-edit').on('submit',function(e){
          $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
          $('.err').text('');
          e.preventDefault();
          var id = $(this).attr('data-tw-id');
          $.ajax({
              type: 'POST',
              data:  new FormData(this),
              processData: false,
              contentType: false,
              cache: false,
              url: '{{ route($route) }}/'+id+'/update',
              success: function (response) {
                  if (response.status == true) {
                      $('#datatable').DataTable().ajax.reload();
                      $('#btn-edit-cancel').click();
                  } else {
                      $.each(response.errors ?? {}, function(key, value) {
                          $('.err-'+key).text(value[0]);
                      })
                  }
                  $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
              },
              error : function(err){
                  $.each(err.responseJSON?.errors ?? {}, function(key, value) {
                      $('.err-'+key).text(value[0]);
                  })
                  $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
              },
          })
      })
    })

function editData(id){
    $('.btn-edit').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-edit')[0].reset();
    $('.err').text('');

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route($route) }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $('#input-edit-student_id').val(response.student_id);
            $('#input-edit-sp_rule_id').val(response.sp_rule_id);
            $('#input-edit-academic_year_id').val(response.academic_year_id);
            $('#input-edit-semester_id').val(response.semester_id);
            $('#input-edit-letter_number').val(response.letter_number);
            $('#input-edit-issued_at').val(response.issued_at ? response.issued_at.substring(0,10) : '');
            $('#input-edit-status').val(response.status);
            $('#input-edit-reason_description').val(response.reason_description);
            $('.btn-edit').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->
