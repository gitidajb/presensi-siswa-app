@extends('layouts.app')

@section('title')
    Berita
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
<link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">

<style>
    .hide{display: none}
</style>
@endsection
{{-- @php $rbac = rbac(); @endphp --}}

@section('js')
<script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>


<script>
    $(document).ready(function() {
        @if (session('success'))
            $(document).scrollTop($(document).height());
        @endif
        $("#comment").keypress(function (e) {
            if(e.which === 13 && !e.shiftKey) {
                e.preventDefault();
                $(this).closest("form").submit();
            }
        });
    })

</script>

@endsection

@section('content')
<!-- BEGIN: Content -->
<div class="content">

    <div class="grid-col-12 gap-6 mt-10 pt-10">
        <div class="col-span-12">
            {{-- section  galeri kegiatan--}}
            <div class="mx-auto bg-white box p-5 sm:px-10 sm:py-20 sm:px-20" style="max-width:48.5rem;font-size:18px">
                <h2 class="intro-y text-3xl font-medium">
                    {{ $data->title }}
                </h2>
                <div class="mt-5 flex text-slate-100 mb-5">
                    <div class="flex">
                        <div>
                           <i data-lucide="user" class="w-5 h-5"></i> 
                        </div>
                        <div class="ml-2">
                            Dibuat Oleh : {{$data->createdBy->name}}
                        </div>
                    </div>
                    <div class="flex ml-6">
                        <div>
                            <i data-lucide="calendar" class="w-5 h-5"></i>
                        </div>
                        <div class="ml-2">
                            {{ Carbon\Carbon::parse($data->created_at)->translatedFormat('d F Y') }}
                        </div>
                    </div>
                </div>

                <div class="mb-10">
                    <img src="{{ $data->thumbnail_url }}" class="w-full" alt="" srcset="">
                </div>
                {!! $data->content !!}

                <div class="intro-y mt-5 pt-5 border-t border-slate-200/60 dark:border-darkmode-400">
                    <div class="text-base sm:text-lg mb-5 font-medium"> {{ $data->komentarsAll->count() }} Responses</div>
                    <div class="form-control hide form-reply border-transparent mt-3 p-5 bg-slate-100 text-xs sm:text-sm" style="margin-bottom: -20px">
                        <div class="flex">
                            <div>
                                <div><b class="user-name"></b></div>
                                <div class="user-comment"></div>
                            </div>
                            <span style="cursor: pointer" onclick="$('.form-reply').addClass('hide');$('[name=parent_id]').val('')" class="ml-auto text-xs text-slate-500">
                                <i data-lucide="x" class="w-5 h-5"></i> 
                            </span>
                        </div>
                    </div>
                    <form action="" method="post">
                        <div class="news__input relative">
                            <i data-lucide="message-circle" class="w-5 h-5 absolute my-auto inset-y-0 ml-6 left-0 text-slate-500"></i> 
                            @csrf
                            <input type="hidden" name="portal_berita_id" value="{{$data->id}}">
                            <input type="hidden" name="parent_id" value="">
                            <textarea name="comment" id="comment" class="form-control border-transparent bg-slate-100 pl-16 py-6 resize-none" rows="1" placeholder="Post a comment..."></textarea>
                        </div>
                        <button type="submit" class="btn mt-2 btn-success">Post Comment</button>
                    </form>
                </div>
                {{-- @endif --}}
        
                <div class="intro-y mt-5 pb-10">
                    @foreach ($data->komentars as $item)
                    @php
                        if ($item->user) {
                            $name = $item->user->name;
                            if ($item->user->avatar == 'user.png') {
                                $avatar = asset('storage/avatar/'.$item->user->avatar);
                            } else {
                                $avatar = asset('storage/'.$item->user->avatar);
                            }
                        } else {
                            $name = $item->name;
                            $avatar = asset('storage/avatar/user.png');
                        }
                    @endphp
                        <div class="pt-5">
                            <div class="flex">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 flex-none image-fit">
                                    <img alt="Midone - HTML Admin Template" class="rounded-full" src="{{$avatar}}">
                                </div>
                                
                                <div class="ml-3 flex-1">
                                    {{-- @if ($rbac['blogs']['update'] == 1) --}}
                                    <div class="flex items-center"> <span class="font-medium"> {{ $name }} </span> <span style="cursor: pointer" onclick="$('[name=parent_id]').val('{{$item->id}}');$('.user-name').text('{{$name}}');$('.user-comment').text(`{{$item->comment}}`);$('.form-reply').removeClass('hide')" class="ml-auto text-xs text-slate-500">Reply</span> </div>
                                    {{-- @endif --}}
                                    <div class="text-slate-500 text-xs sm:text-sm"> {{ Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y') }} </div>
                                    <div class="mt-2"> <pre>{{ $item->comment }}</pre> </div>
                                </div>
                            </div>
                        </div>
                        @foreach ($item->reply as $item1)
                            @php
                                if ($item1->user) {
                                    $name1 = $item1->user->name;
                                    if ($item1->user->avatar == 'user.png') {
                                        $avatar1 = asset('storage/avatar/'.$item1->user->avatar);
                                    } else {
                                        $avatar1 = asset('storage/'.$item1->user->avatar);
                                    }
                                } else {
                                    $name1 = $item1->name;
                                    $avatar1 = asset('storage/avatar/user.png');
                                }
                            @endphp
                            <div class="pt-5 ml-8">
                                <div class="flex">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 flex-none image-fit">
                                        <img alt="Midone - HTML Admin Template" class="rounded-full" src="{{ $avatar1 }}">
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <div class="flex items-center"> <span class="font-medium"> {{ $name1 }} </span> </div>
                                        <div class="text-slate-500 text-xs sm:text-sm"> {{ Carbon\Carbon::parse($item1->created_at)->translatedFormat('d F Y') }} </div>
                                        <div class="mt-2"><pre>{{ $item1->comment }}</pre></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>
                <!-- END: Comments -->
            </div>
            {{-- end section galeri kegiatan --}}
        </div>
    </div>


</div>
<!-- END: Content -->
@endsection