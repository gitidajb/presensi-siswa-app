@extends('layouts.fronts.app')

@section('title')
    Berita Terbaru
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection

@section('content')

@if ($news->count() > 6)
<div class="mb-10 mb-10" style="padding-top: 30px;padding-bottom: 00px;">
    <div class="container sm:px-28">
        <h2 class="intro-y text-3xl font-medium mt-10">
            Berita
        </h2>
        <div class="intro-y flex items-center text-base text-slate-100 mt-2">
            <div class="mr-auto">
                Berita Terbaru
            </div>
        </div>
        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-9">
                <div class="intro-y grid grid-cols-12 box">
                    <div class="col-span-6 lg:col-span-4">
                        <div class="p-5">
                            <a href="{{route('portal', $news->first()->slug)}}" class="block font-medium text-base"> {{ cutTitle($news->first()->title) }} </a> 
                            <div class="text-slate-600 dark:text-slate-500 mt-2">{!! cutDescription($news->first()->description, 50, route('portal', $news->first()->slug)) !!}</div>
                        </div>
                    </div>
                    <div class="col-span-6 lg:col-span-8">
                        <div class="news">
                            <div class="news__preview image-fit">
                                <img alt="Midone - HTML Admin Template" class="rounded-md-top-right" src="{{ $news->first()->thumbnail_url }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="intro-y grid grid-cols-12">
                    <div class="col-span-12 lg:col-span-12">
                        <div class="">
                            <div class="h-40 2xl:h-56 image-fit">
                                <img alt="Midone - HTML Admin Template" class="rounded-md-left-bottom" src="{{ $news[1]->thumbnail_url }}">
                            </div>
                            <div class="p-5">
                                <a href="{{route('portal', $news[1]->slug)}}" class="block font-medium text-base">  {{ cutTitle($news[1]->title) }} </a> 
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $news[2]->thumbnail_url }}">
                    </div>
                    <a href="{{route('portal', $news[2]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[2]->title, 8) }}</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[2]->description, 15, route('portal', $news[2]->slug)) !!} </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $news[3]->thumbnail_url }}">
                    </div>
                    <a href="{{route('portal', $news[3]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[3]->title, 8) }}</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[3]->description, 15, route('portal', $news[3]->slug)) !!} </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $news[4]->thumbnail_url }}">
                    </div>
                    <a href="{{route('portal', $news[4]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[4]->title, 8) }}</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[4]->description, 15, route('portal', $news[4]->slug)) !!} </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                <div class="intro-y grid grid-cols-12 gap-6">
                    <div class="col-span-12 lg:col-span-12">
                        <div class="intro-y grid grid-cols-12 box">
                            <div class="col-span-6 lg:col-span-6">
                                <div class="news">
                                    <div class="h-40 2xl:h-56  image-fit">
                                        <img alt="Midone - HTML Admin Template" class="rounded-md-left-top" src="{{ $news[5]->thumbnail_url }}">
                                    </div>
                                </div>
                            </div>
                            <div class="col-span-6 lg:col-span-6">
                                <div class="p-5">
                                    <a href="{{route('portal', $news[5]->slug)}}" class="block font-medium text-base">{{ cutTitle($news[5]->title, 6) }}</a> 
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-12">
                        <div class="intro-y grid grid-cols-12 box">
                            <div class="col-span-6 lg:col-span-6">
                                <div class="news">
                                    <div class="h-40 2xl:h-56  image-fit">
                                        <img alt="Midone - HTML Admin Template" class="rounded-md-left-top" src="{{ $news[6]->thumbnail_url }}">
                                    </div>
                                </div>
                            </div>
                            <div class="col-span-6 lg:col-span-6">
                                <div class="p-5">
                                    <a href="{{route('portal', $news[6]->slug)}}" class="block font-medium text-base">{{ cutTitle($news[6]->title, 6) }}</a> 
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>
@endif


<div class="mb-10 mb-10" style="padding-top: 30px;padding-bottom: 00px;">
    <div class="container sm:px-28">
        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
            
            @foreach ($news as $key => $item)
                @if ($key > 7)
                    <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                        <div class="p-5">
                            <div class="h-40 2xl:h-56 image-fit">
                                <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $item->thumbnail_url }}">
                            </div>
                            <a href="{{route('portal', $item->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($item->title, 8) }}</a> 
                            <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($item->description, 15, route('portal', $item->slug)) !!} </div>
                        </div>
                    </div>
                @endif
            @endforeach

        </div>
    </div>
</div>

<!-- END: Content --> 
@endsection