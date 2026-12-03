    <!-- BEGIN: edit Confirmation Modal -->
    <div id="edit-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="intro-y box">
                  <div id="input" class="p-5">
                      <div class="flex">
                            <h2 class="font-medium text-base mr-auto">
                                Edit {{ ucfirst(segments()) }}
                            </h2>
                            <a data-tw-dismiss="modal" href="javascript:;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="x" data-lucide="x" class="lucide lucide-x w-8 h-8 text-slate-400"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </a>
                      </div>
                      <form action="" id="form-edit" data-tw-id="" enctype="multipart/form-data" method="post">
                          @csrf
                            <input type="hidden" name="parent_id" id="edit_parent_id" value="">
                            <textarea name="icons" id="edit_icons" class="hide"></textarea>
                            <div class="dropdown">
                                <button id="lable-dropdown" type="button" class="p-3 border form-control flex" aria-expanded="false" data-tw-toggle="dropdown">
                                Menu Utama
                                </button>
                                <div class="dropdown-menu w-60" id="menuDropdown">
                                <ul class="dropdown-content dropdown-contents">
                                    <li>
                                    <a href="#" class="flex">
                                        <div class="">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-layers-3"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"></path><path d="m6.08 9.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path><path d="m6.08 14.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"></path></svg>
                                        </div>
                                        <div class="ml-2"> 
                                            Menu Utama
                                        </div>
                                    </a>
                                </li>
                                    @foreach ($menus as $menu)
                                        <li>
                                            <a href="#" onclick="editSetMenu(this)" data-id="{{$menu->id}}" id="drop-{{$menu->id}}" class="flex link-drop">
                                                <div class=""> {!! $menu->icons !!} </div>
                                                <div class="ml-2"> 
                                                    {{ $menu->name }} 
                                                    @if($menu->children->isNotEmpty())
                                                        <i data-lucide="chevron-down" class="top-menu__sub-icon"></i>
                                                    @endif
                                                </div>
                                            </a>
                                            @if($menu->children->isNotEmpty())
                                                <ul class="dropdown-content dropdown-contents">
                                                    @include('pages.portal.menu.submenu', ['children' => $menu->children])
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                </div>
                            </div>
                            <div>
                                <label for="input-edit-name" class="form-label">Menu</label>
                                <div class="input-group">
                                    <div id="icon-edit-preview"  data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal-icons" class="input-group-text icon-edit-preview">

                                    </div>
                                    <input id="input-edit-name" name="name" type="text" class="form-control" placeholder="Menu">
                                </div>
                                <div class="form-help text-danger err err-name"></div>
                            </div>

                            <div class="mt-3">
                                <label for="input-add-order" class="form-label">Urutan Posisi</label>
                                <input id="input-add-order" name="order" type="number" class="form-control" placeholder="Urutan Posisi">
                                <div class="form-help text-danger err err-order"></div>
                            </div>
                            
                            <div class="mt-3">
                                <label for="input-edit-status" class="form-label">Status</label>
                                <select name="status" class="form-control" id="input-edit-status">
                                    <option value="true">AKTIF</option>
                                    <option value="false">TIDAK AKTIF</option>
                                </select>
                                <div class="form-help text-danger err err-status"></div>
                            </div>
                            
                            <div class="mt-3">
                                <button type="button" data-tw-dismiss="modal" id="btn-edit-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                <button type="submit"  id="btn-edit" class="btn btn-edit btn-custom-warning w-24"> Update </button>
                            </div>

                          </div>
                      </form>
                  </div>
              </div>
          </div>
      </div>
  </div>

  <div id="edit-confirmation-modal-icons" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="flex pb-5">
                        <h2 class="font-medium text-base mr-auto">
                          Pilih Menu Icons
                        </h2>
                        <a data-tw-dismiss="modal" href="javascript:;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" icon-name="x" data-lucide="x" class="lucide lucide-x w-8 h-8 text-slate-400"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </a>
                    </div>
                    <form action="" id="form-add" enctype="multipart/form-data" method="post">
                        @csrf
                        <div class="preview">
                          @include('pages.portal.'.request()->route()->getName().'.icons.icons')
                        </div>
                        <button type="button" data-tw-dismiss="modal" id="btn-edit-icon-close" class="btn btn-outline-secondary w-24 hide mr-1"></button>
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
        $('#btn-edit').removeClass('btn-custom-warning').attr('type', 'button').addClass('btn-light').text('Loading...');

        $('.err').text('');
        e.preventDefault();
        var id = $(this).attr('data-tw-id');
        $.ajax({
            type: 'POST',
            data:  new FormData(this),
            processData: false,
            contentType: false,  
            cache: false,
            url: '{{ url(\Request::route()->getName()) }}/'+id+'/update',
            success: function (response) {
                if (response.status == true) {
                    window.location.reload();
                } else {
                    $.each(response.data, function(key, value) {
                        $('.err-'+key).text(value[0]);
                    })
                }
                $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
            },
            error : function(err){
                $.each(err.responseJSON.errors, function(key, value) {
                    $('.err-'+key).text(value[0]);
                })
                $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
            },
        })
    })

        

  })

function editSetMenu(e){
    if (!$(e).hasClass('cursor-disable')) {
        var html = $(e).html();
        $('#lable-dropdown').html(html).click();
        $('#edit_parent_id').val($(e).attr('data-id'));
    } 
}

function editData(id){
    $('.link-drop').removeClass('text-success');
    $('.link-drop').removeClass('cursor-disable');
    $('#btn-edit').removeClass('btn-custom-warning').attr('type', 'button').addClass('btn-light').text('Loading...');
    $('#form-edit')[0].reset();
    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        url: '{{ route(\Request::route()->getName()) }}/'+id+'/edit',
        success: function (response) {
            $('#form-edit').attr('data-tw-id', response.id);
            $('[name=_token]').val('{{ csrf_token() }}');
            $('#input-edit-name').val(response.name)
            $('#icon-edit-preview').html(response.icons)
            $('#drop-'+response.id).addClass('cursor-disable');
            $('#edit_icons').val(response.icons);
            $('#input-add-order').val(response.order);
            $('#input-edit-status').val(response.is_active == 1 ? 'true' : 'false');
            $('#edit_parent_id').val(response.parent_id);

            if (response.parent) {
                $('#lable-dropdown').html(`
                <div class=""> `+response.parent.icons+` </div>
                <div class="ml-2"> 
                    `+response.parent.name+`
                </div>
                `);
                $('#drop-'+response.parent.id).addClass('text-success');
            }

            $('#btn-edit').addClass('btn-custom-warning').attr('type', 'submit').removeClass('btn-light').text('Update');
        },
    })
}

  </script>
  <!-- END: edit Confirmation Modal -->