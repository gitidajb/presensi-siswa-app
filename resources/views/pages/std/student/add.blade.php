<!-- BEGIN: Add Modal -->
<div id="add-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="intro-y box">
        <div id="input" class="p-5">
          <div class="flex flex-col sm:flex-row items-center pb-5">
            <h2 class="font-medium text-lg mr-auto">Tambah {{ $title }}</h2>
          </div>

          <form action="" id="form-add" enctype="multipart/form-data" method="post">
            @csrf
            @include($viewDir.'_form', ['prefix' => 'add'])

            <div class="mt-8 border-t border-slate-200/60 dark:border-darkmode-400 pt-4 flex justify-end">
              <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
              <button type="submit" id="btn-add" class="btn btn-custom-warning w-24">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- END: Add Modal -->

<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function btnState(loading) {
        $('#btn-add').toggleClass('btn-custom-warning', !loading).toggleClass('btn-light', loading)
                     .prop('disabled', loading).text(loading ? 'Loading...' : 'Simpan');
    }

    $('#form-add').on('submit', function (e) {
        e.preventDefault();
        var form = this;
        btnState(true);
        StudentForm.clearErrors(form);

        $.ajax({
            type: 'POST',
            url: '{{ route(\Request::route()->getName()) }}',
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
                    $('#btn-add-cancel').click();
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

// dipanggil dari tombol "Add" di index
function add() {
    $('#form-add')[0].reset();
    StudentForm.clearErrors('#form-add');
    StudentForm.resetDocs('add');
    StudentForm.setAvatar('add', null);
    StudentForm.loadClasses('add');
    $('#form-add [data-tw-target="#add-tab-biodata"]').trigger('click');   // selalu mulai dari tab pertama
}
</script>
