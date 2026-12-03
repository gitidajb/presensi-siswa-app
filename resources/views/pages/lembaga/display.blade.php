    <!-- BEGIN: edit Confirmation Modal -->
    <div id="display-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="intro-y box">
                  <div id="input" class="p-5">
                      <div class="flex flex-col sm:flex-row items-center pb-5">
                          <h2 class="font-medium text-base mr-auto">
                            Atur Tampilan
                          </h2>
                      </div>
                      <form action="" id="form-display" data-tw-id="" enctype="multipart/form-data" method="post">
                          @csrf
                          {{-- @method('put') --}}
                          <div class="preview">
                            <div>
                                <label for="input-display-logo" class="form-label">Logo lembaga</label>
                                <div class="input-group">
                                    <input id="input-display-logo" name="logo" type="file" class="form-control">
                                    <div id="input-group-2" class="input-group-text cursor-pointer idpel-trash"> <i onclick="$('#input-display-logo').val(null)" class="fa fa-trash"></i> </div>
                                </div>
                                <small class="text-slate-500">Pastikan ukuran logo berdimensi 2:2</small>
                                <div class="form-help text-danger err err-logo"></div>
                            </div>

                            <div>
                                <label for="input-display-background" class="form-label">Background</label>
                                <div class="input-group">
                                    <input id="input-display-background" style="height: 40px" name="background" type="color" value="#13a2bf" class="form-control">
                                    <div id="input-group-2" class="input-group-text cursor-pointer idpel-trash"> <i onclick="$('#input-display-background').val('#13a2bf')" class="fa fa-trash"></i> </div>
                                </div>
                                <div class="form-help text-danger err err-background"></div>
                            </div>

                            <div>
                                <label for="input-display-text_color" class="form-label">Text Color</label>
                                <div class="input-group">
                                    <input id="input-display-text_color" style="height: 40px" name="text_color" type="color" value="#ffffff" class="form-control">
                                    <div id="input-group-2" class="input-group-text cursor-pointer idpel-trash"> <i onclick="$('#input-display-text_color').val('#ffffff')" class="fa fa-trash"></i> </div>
                                </div>
                                <div class="form-help text-danger err err-text_color"></div>
                            </div>

                            <div class="mt-3">
                                <button type="button" data-tw-dismiss="modal" id="btn-display-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                <button type="submit"  id="btn-display" class="btn btn-display btn-custom-warning w-24"> Update </button>
                            </div>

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




    $('#form-display').on('submit',function(e){
        $('.btn-display').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');
        $('.err').text('');
        e.preventDefault();
        var id = $(this).attr('data-tw-id');
        $.ajax({
            type: 'POST',
            data:  new FormData(this),
            processData: false,
            contentType: false,  
            cache: false,
            url: '{{ url(\Request::route()->getName()) }}/'+id+'/display',
            success: function (response) {
                if (response.status == true) {
                    $('#datatable').DataTable().ajax.reload();
                    $('#btn-display-cancel').click();
                } else {
                    $.each(response.data, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                }
                $('.btn-display').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors, function(key, value) {
                    $('.err-'+key).text(value[0]);
                })
                $('.btn-display').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
            },
        })
    })

        

  })



function displayData(id){
    $('.btn-display').removeClass('btn-custom-warning').addClass('btn-light').text('Loading...');

    $('#form-display')[0].reset();
    $('.err').text('');


    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ url(\Request::route()->getName()) }}/'+id+'/edit',
        success: function (response) {
            var logo = '#fff';
            var background = '#13a2bf';
            if (response.logo) {
                var logo = response.logo;
            }
            if (response.background) {
                var background = response.background;
            }
            $('#form-display').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $('#input-display-logo').attr('value',logo);
            $('#input-display-background').attr('value',background);
            $('.btn-display').removeClass('btn-light').addClass('btn-custom-warning').text('Update');
        },
    })
}
  </script>
  <!-- END: edit Confirmation Modal -->