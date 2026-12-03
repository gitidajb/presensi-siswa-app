@extends('layouts.app')

@section('title')
    Edit Berita
@endsection

@section('css')

<style>
    .table-overflow-x{ border-top: solid 1px #e5e7eb}
    .hide{display: none}
    .note-modal-backdrop{
        z-index: 111 !important;
        display: none !important;
        background: transparent !important;
    }
    .dropdown-contents{
        margin-top: 0 !important;
        padding: 0 1rem !important;
        box-shadow: none !important;
    }
    .dropdown-contents li a{
        padding: 0.5rem !important;
    }
    .dropdown-contents li a:hover{
        color: rgb(var(--color-blue) / 1);
    }
    .dropdown-contents li .cursor-disable:hover{
        color: gray;
    }
    .cursor-disable{
        cursor: not-allowed
    }
</style>
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{asset('library/select2/dist/css/select2.min.css')}}">

@endsection

@section('js')
    {{-- <script src="{{ asset('dist/js/ckeditor-classic.js') }}"></script> --}}
    
    
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

    <script>
        $('#content').summernote({
          placeholder: 'Hello stand alone ui',
          tabsize: 2,
          height: 800,
          toolbar: [
            ['style', ['style']],
            ['fontsize', ['fontsize']],
            ['font', ['fontname']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview']]
          ],
          fontNames: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Roboto', 'Open Sans'], // Custom fonts
          fontNamesIgnoreCheck: ['Roboto', 'Open Sans'], // Ignore check if font is not installed locally
        });
      </script>
    <script src="{{ asset('library/select2/dist/js/select2.full.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({ tags: true });
            $('.form-title').on('keyup', function() {
                $('#slug').val($(this).val().toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g,''));
            })

            $('.form-data').submit(function(e) {
                e.preventDefault();
                $('.err').text('');
                $('.response').text('');

                setTimeout(() => {
                    $('.response').text('');
                }, 5000);

                $.ajax({
                    type: 'POST',
                    data:  new FormData(this),
                    processData: false,
                    contentType: false,
                    cache: false,
                    url: '{{ route("portal.news.update", $data->id)}}',
                    success: function (response) {
                        if (response.status == true) {
                            $('.response').addClass('text-success').removeClass('text-danger').text(response.message);
                            if ($('[name=submit]').val() == 'preview') {
                                window.open('{{route("portal.news")}}/'+response.data.id+'/preview', '_blank');
                            } 
                            window.location.href = '{{route("portal.news")}}';
                        } else {
                            $('.response').addClass('text-danger').removeClass('text-success').text(response.message);
                            $.each(response.data, function(key, value) {
                                $('.err-'+key).text(value[0]);
                            })
                        }
                    },
                    error : function(error){
                      // console.log(error.responseJSON.errors);
                      $.each(error.responseJSON.errors, function(key, value) {
                        $('.err-'+key).text(value[0]);
                      })
                    }
                })
            })
        })


      function editSetMenu(e){
        if (!$(e).hasClass('cursor-disable')) {
          var html = $(e).html();
          $('#lable-dropdown').html(html).click();
          // $('#edit_parent_id').val($(e).attr('data-id'));
        } 
      }
    </script>

@endsection

@section('content')
<!-- BEGIN: Content -->
<div class="content">
<form action="{{url('berita')}}" class="form-data" method="post">
<input type="hidden" name="submit" value="preview">
@csrf
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">
            Edit Berita
        </h2>
        <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
            <div class="response mr-2 mt-2"> </div>
            <button onclick="$('[name=submit]').val('preview'); $(this).submit()" type="button" class="btn box mr-2 flex items-center ml-auto sm:ml-0"> <i class="w-4 h-4 mr-2" data-lucide="eye"></i> Simpan Dan Lihat </button>
            <button onclick="$('[name=submit]').val('save'); $(this).submit()" type="button" class="btn box mr-2 flex items-center ml-auto sm:ml-0"> <i data-lucide="file-text" class="w-4 h-4 mr-2"></i> Simpan </button>
        </div>
    </div>
    <div class="pos intro-y grid grid-cols-12 gap-5 mt-5">
        <!-- BEGIN: Post Content -->
        <div class="intro-y col-span-12 lg:col-span-8">
            <input type="text" name="title" value="{{$data->title}}" class="intro-y @error('title') border-danger @enderror form-title form-control py-3 px-4 box pr-10" placeholder="Title">
            <div class="err err-title text-danger mt-2"></div>
            <div class="mt-5">

                <div class="flex">
                    <div class="z-30 rounded-l flex items-center justify-center bg-slate-100 border text-slate-500 dark:bg-darkmode-700 dark:border-darkmode-800 dark:text-slate-400 px-2"> {{ url('').'/' }} </div> 
                    <input type="text" name="slug" id="slug" value="{{$data->slug}}" class="intro-y form-control py-3 px-4 box pr-10" placeholder="Slug">
                </div>
                <div class="err err-slug text-danger mt-2"></div>
            </div>
            <div class="intro-y mt-5">
                <div class="intro-y box p-5">
                    <textarea name="content" id="content" class="editor" placeholder="Buat Berita Baru">{!! $data->content !!}</textarea>
                </div>
            </div>
            <div class="err err-content text-danger mt-2"></div>
        </div>
        <!-- END: Post Content -->
        <!-- BEGIN: Post Info -->
        @php
            $kategori = [];
            foreach ($data->kategoris as $key => $value) {
              $kategori[] = $value->portal_menu_id;
            }
            function setChildMenu($menu, $kategori){
              foreach ($menu as $key => $value) {
                echo "<option class='ml-3' ".(in_array($value->id, $kategori) ? 'selected' : '')." value='$value->id'> $value->name </option>";
                if ($value->children) {
                  setChildMenu($value->children, $kategori);
                }
              }
            }

            $tagsId = $data->tags->pluck('portal_tag_id')->toArray();
        @endphp
        <div class="col-span-12 lg:col-span-4">
            <div class="intro-y box p-5">
                <div class="mt-3">
                    <label for="post-form-3" class="form-label">Kategori</label>
                    <select name="portal_menu_id[]" data-placeholder="Select your favorite actors" class="tom-select w-full">
                      @foreach ($menus as $item)
                        <option {{ (in_array($item->id, $kategori) ? 'selected' : '') }} value="{{ $item->id }}"> {{ $item->name }} </option>
                        @if ($item->children)
                          {{ setChildMenu($item->children, $kategori) }}
                        @endif
                      @endforeach
                    </select>
                </div>

                <div class="mt-3">
                    <label for="post-form-3" class="form-label">Tags</label>
                    <select name="tags[]" data-placeholder="Select your favorite actors" class="tom-select w-full" multiple>
                        @foreach ($tags as $item)
                            <option {{ (in_array($item->id, $tagsId) ? 'selected' : '') }} value="{{ $item->id }}"> {{ $item->name }} </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="mt-3">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control" id="description" rows="5">{{$data->description}}</textarea>
                    <div class="err err-description text-danger mt-2"></div>
                </div>
                <div class="mt-5">
                    <div>
                        <label for="post-form-7" class="form-label">Thumnail</label>
                        @if ($data->thumbnail_url)
                            <div class="w-40 h-24 image-fit rounded-md overflow-hidden mb-2">
                                <img src="{{ $data->thumbnail_url }}" alt="Thumbnail saat ini">
                            </div>
                        @endif
                        <input id="post-form-7" name="thumbnail" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('thumbnail') border-danger @enderror">
                        <div class="err err-thumbnail text-danger mt-2"></div>
                    </div>
                </div>

                <div class="form-check form-switch flex flex-col items-start mt-3">
                    <label for="post-form-5" class="form-check-label ml-0 mb-2">Published</label>
                    <input id="post-form-5" {{($data->is_publish == 1) ? 'checked' : ''}} name="published" class="form-check-input" type="checkbox">
                </div>

                <div class="form-check form-switch flex flex-col items-start mt-3">
                    <label for="post-form-5" class="form-check-label ml-0 mb-2">Jadikan Slider</label>
                    <input id="post-form-5" {{($data->is_carousel == 1) ? 'checked' : ''}} name="is_carousel" class="form-check-input" type="checkbox">
                </div>
            </div>
        </div>
        <!-- END: Post Info -->
    </div>
</form>
</div>
<!-- END: Content -->


@endsection