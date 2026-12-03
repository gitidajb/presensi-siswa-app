<!-- BEGIN: Edit Modal -->
<div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="intro-y box">
        <div id="input" class="p-5">
          <div class="flex flex-col sm:flex-row items-center pb-5">
            <h2 class="font-medium text-lg mr-auto">Edit {{ $title }}</h2>
          </div>

          <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
            @csrf
            @include($viewDir.'_form', ['prefix' => 'edit'])

            <div class="mt-8 border-t border-slate-200/60 dark:border-darkmode-400 pt-4 flex justify-end">
              <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
              <button type="submit" id="btn-edit" class="btn btn-edit btn-custom-warning w-24">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- END: Edit Modal -->

<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function btnState(loading) {
        $('.btn-edit').toggleClass('btn-custom-warning', !loading).toggleClass('btn-light', loading)
                      .prop('disabled', loading).text(loading ? 'Loading...' : 'Update');
    }
    window.editBtnState = btnState;

    $('#form-edit').on('submit', function (e) {
        e.preventDefault();
        var form = this, id = $(form).attr('data-tw-id');
        btnState(true);
        StudentForm.clearErrors(form);

        $.ajax({
            type: 'POST',
            url: '{{ route(\Request::route()->getName()) }}/' + id + '/update',
            data: new FormData(form),
            processData: false,
            contentType: false,
            cache: false,
            success: function (response) {
                if (response.status == false) {
                    StudentForm.showErrors(form, response.errors || response.data);
                    if (response.message) { $(form).find('.err-general').append(StudentForm.esc(response.message)); }
                } else {
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-edit-cancel').click();
                }
                btnState(false);
            },
            error: function (err) {
                var json = err.responseJSON || {};
                StudentForm.showErrors(form, json.errors);
                if (!json.errors && json.message) { $(form).find('.err-general').text(json.message); }
                btnState(false);
            }
        });
    });
});

// dipanggil dari tombol edit di datatable
function editData(id) {
    var form = $('#form-edit');
    form[0].reset();
    StudentForm.clearErrors(form);
    StudentForm.resetDocs('edit');
    StudentForm.unlockRombel('edit');
    StudentForm.setAvatar('edit', null);
    form.find('[data-tw-target="#edit-tab-biodata"]').trigger('click');
    window.editBtnState(true);

    // kelas dimuat dulu supaya nilai class_id bisa langsung dipilih
    StudentForm.loadClasses('edit').then(function () {
        return $.getJSON('{{ route(\Request::route()->getName()) }}/' + id + '/edit');
    }).done(function (student) {
        form.attr('data-tw-id', student.id);
        StudentForm.fillForm(form, StudentForm.shape(student));
        // kelas siswa saat ini = kelas dari classroom terakhir; kolom students.class_id bisa usang (mis. setelah kenaikan kelas)
        var cur = student.class_room_latest || {};
        StudentForm.selectClass('edit', cur.class_id || student.class_id, (cur['class'] && cur['class'].name) || student.current_classroom);
        // jurusan siswa (ppdb_jurusans)
        StudentForm.selectJurusan('edit', student);
        // asrama saat ini (std_student_boardings)
        StudentForm.selectBoarding('edit', StudentForm.currentBoarding(student));
        // tahun ajaran & kelas: kosong -> bisa dipilih, sudah ada -> read-only
        StudentForm.applyRombelLock('edit', student.rombel_lock);
        StudentForm.setAvatar('edit', student.avatar_url);
        (student.documents || []).forEach(function (d) { StudentForm.addDocRow('edit', d); });
        window.editBtnState(false);
    }).fail(function () {
        window.editBtnState(false);
        form.find('.err-general').text('Gagal memuat data siswa.');
    });

    $('#edit-confirmation-modal').modal('show');
}
</script>