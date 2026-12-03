@extends('layouts.fronts.app')

@section('title')
    {{ $berita->title }}
@endsection

@section('css')
    <style>
        .col-span-8 {
            grid-column: span 8 / span 8;
        }
        .col-span-4 {
            grid-column: span 4 / span 4;
        }
        @media (max-width: 640px) {
            .col-span-8, .col-span-4 {
                grid-column: span 12 / span 12;
            }
            .col-span-4 {
                grid-column: span 12 / span 12;
            }
            .sm\:h-56{
                height: 13rem;
            }
        }
        .image-fit img{
            border-radius: 0.375rem 0 0 0.375rem;
        }
    </style>
@endsection

@section('js')
    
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
{{-- START: Content --}}
    <!-- BEGIN: Content View -->
    <div class="bg-sketsa mt-10 h-full-vh sm:px-28 pb-10">
        <div class="content container content-p-0">


            <div class="grid grid-cols-12 gap-6 mt-10">
                <div class="col-span-8">
                    {{-- section  galeri kegiatan--}}
                    <div class="mx-auto bg-white box p-5 sm:py-20 sm:px-20" style="font-size:18px">
                    {{-- <div class="mx-auto bg-white box p-5 sm:px-10 sm:py-20 sm:px-20" style="max-width:48.5rem;font-size:18px"> --}}
                        <h2 class="intro-y text-3xl font-medium">
                            {{ $berita->title }}
                        </h2>
                        <div class="mt-5 flex text-slate-100 mb-5">
                            <div class="flex">
                                <div>
                                   <i data-lucide="user" class="w-5 h-5"></i> 
                                </div>
                                <div class="ml-2">
                                    <span class="m-hide">Dibuat Oleh :</span> {{$berita->createdBy->name}}
                                </div>
                            </div>
                            <div class="flex ml-6">
                                <div>
                                    <i data-lucide="calendar" class="w-5 h-5"></i>
                                </div>
                                <div class="ml-2">
                                    {{ Carbon\Carbon::parse($berita->created_at)->translatedFormat('d F Y') }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-10">
                            <img src="{{ $berita->thumbnail_url }}" class="w-full" alt="" srcset="">
                        </div>
                        {!! $berita->content !!}

                        <div class="mt-10">
                            @foreach ($berita->tags as $tag)
                                <span style="color: {{ $tag->tag->color }}" class="btn btn-outline-secondary py-1 px-2 mr-2 mb-2">#{{ $tag->tag->name }}</span>
                            @endforeach
                        </div>
                        <div class="intro-y mt-5 pt-5 border-t border-slate-200/60 dark:border-darkmode-400">
                            <div class="text-base sm:text-lg mb-5 font-medium"> {{ $berita->komentarsAll->count() }} Responses</div>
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
                            <div class="news__input relative">
                                <form action="" method="post">
                                    @csrf
                                    <input type="hidden" name="portal_berita_id" value="{{$berita->id}}">
                                    <input type="hidden" name="parent_id" value="">
                                    @if (session('guest'))
                                        <input type="hidden" name="name" value="{{session('guest')['name']}}">
                                        <input type="hidden" name="email" value="{{session('guest')['email']}}">
                                    @endif
                                    @if (!auth()->check())
                                        @if (!session('guest'))
                                            <div class="flex">
                                                <input type="text" name="name" class="form-control bg-slate-100" placeholder="Nama">
                                                <input type="text" name="email" class="form-control bg-slate-100" placeholder="Email">
                                            </div>
                                        @endif
                                    @endif
                                    <textarea name="comment" id="comment" class="form-control border-transparent bg-slate-100  py-6 resize-none" rows="1" placeholder="Tulis komentar anda kemudian tekan enter"></textarea>
                                    <button type="submit" class="btn mt-2 btn-success">Post Comment</button>
                                    @error('comment')
                                        <div class="text-danger mt-2 err">{{ $message }}</div>
                                    @enderror
                                </form>
                            </div>
                        </div>
                        {{-- @endif --}}
                
                        <div class="intro-y mt-5 pb-10">
                            @foreach ($berita->komentars as $item)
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
                                            <div class="mt-2 text-slate-200"> <pre style="font-family: Arial, Helvetica, sans-serif">{{ $item->comment }}</pre> </div>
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
                                                <div class="mt- text-slate-2002"><pre style="font-family: Arial, Helvetica, sans-serif">{{ $item1->comment }}</pre></div>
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

                <div class="col-span-4">
                    <h2 class="intro-y text-3xl font-medium box intro-y grid p-5 mb-5">
                        Postingan Terbaru
                    </h2>
                    
                    <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                        <div class="intro-y grid grid-cols-12 gap-6">
                            @foreach ($news as $list)
                                <div class="col-span-12 lg:col-span-12">
                                    <div class="intro-y grid grid-cols-12 box">
                                        <div class="col-span-6 lg:col-span-6">
                                            <div class="news">
                                                <div class="h-40 sm:h-56 image-fit">
                                                    <img alt="Midone - HTML Admin Template" class="rounded-md-left-top" src="{{ $list->thumbnail_url }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-span-6 lg:col-span-6">
                                            <div class="p-3">
                                                <a href="{{route('portal', $list->slug)}}" class="block font-medium text-base">{{ cutTitle($list->title, 6) }}</a> 
                                                <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($list->created_at)->translatedFormat('d F Y') }}</div>
                                                <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($list->description, 7, route('portal', $list->slug)) !!} </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                            @endforeach
                        </div>
                    </div>
                    
                    <h2 class="intro-y text-3xl font-medium box intro-y mt-5 grid p-5 mb-5">
                        Artikel Terkait
                    </h2>
                    
                    <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                        <div class="intro-y grid grid-cols-12 gap-6">
                            @foreach ($related as $list)
                                <div class="col-span-12 lg:col-span-12">
                                    <div class="intro-y grid grid-cols-12 box">
                                        <div class="col-span-6 lg:col-span-6">
                                            <div class="news">
                                                <div class="h-40 sm:h-56 image-fit">
                                                    <img alt="Midone - HTML Admin Template" class="rounded-md-left-top" src="{{ $list->thumbnail_url }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-span-6 lg:col-span-6">
                                            <div class="p-3">
                                                <a href="{{route('portal', $list->slug)}}" class="block font-medium text-base">{{ cutTitle($list->title, 6) }}</a> 
                                                <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($list->created_at)->translatedFormat('d F Y') }}</div>
                                                <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($list->description, 7, route('portal', $list->slug)) !!} </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    <!-- END: Content View --> 
<!-- END: Content --> 
@endsection