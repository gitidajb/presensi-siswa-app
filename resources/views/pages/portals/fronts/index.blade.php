@extends('layouts.fronts.app')

@section('title')
    Home Page
@endsection

@section('css')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css"/>
<style>
    .before\:from-black\/90::before{
        border-radius: 10px !important;
    }
    .before\:bg-gradient-to-t::before {
        content: var(--tw-content);
        background-image: linear-gradient(to top, rgba(0,0,0,0.6), rgba(0,0,0,0.01)) !important;
    }
    .rounded-md-top-right{
        border-radius: 0 0.375rem 0.375rem 0;
    }
    .rounded-md-left-bottom{
        border-radius: 0.375rem 0.375rem 0 0;
    }
    .rounded-md-left-top{
        border-radius: 0.375rem 0 0 0.375rem;
    }
</style>
@endsection

@section('js')
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
<script type="text/javascript">
    $(document).ready(function(){
        $('.carousel').slick({
            slidesToShow: 2,          
            slidesToScroll: 1,     
            swipeToSlide: true,    
            autoplay: true,           
            autoplaySpeed: 3000,    
            infinite: true,  
            arrows: false,             
            dots: false, 
            responsive: [
                {
                    breakpoint: 1024, 
                    settings: {
                        slidesToShow: 1
                    }
                }
            ]
        });

        $('.carousel-cerita-alumni').slick({
            slidesToShow: 3,          
            slidesToScroll: 1,      
            swipeToSlide: true,  
            autoplay: true,           
            autoplaySpeed: 3000,    
            infinite: true,  
            arrows: false,             
            dots: false, 
            responsive: [
                {
                    breakpoint: 1024, 
                    settings: {
                        slidesToShow: 1
                    }
                }
            ]
        });
        
    });
</script>
@endsection

@section('content')
{{-- slider --}}
<div class="container container-carousel sm:px-28 mb-10">
    @if ($carousel->count() > 0)
    <div class="bg-gradients"></div>
    <div class="content">
        <div class="grid text-center carousel grid-cols-12">
            @foreach ($carousel as $item)
            <div class="col-span-6 pl-5 py-5">
                <div class="ima">
                    <div class="h-[420px] before:block before:absolute before:w-full before:h-full before:top-0 before:left-0 before:z-10 before:bg-gradient-to-t before:from-black/90 before:to-black/10 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-t-md" src="{{ $item->thumbnail_url }}">
                        <div class="absolute bottom-0 text-left text-white px-5 pb-6 z-10"> 
                            @foreach ($item->kategoris as $v)
                                <span class="bg-white/20 px-2 py-1 mr-2 rounded"> {{ $v->menu->name }} </span> 
                            @endforeach
                            <a href="{{ route('portal', $item->slug) }}" class="block font-medium text-xl mt-3"> {{ cutTitle($item->title, 10) }} </a> 
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
<!-- END: Content -->


<div class="" style="padding-top: 30px;padding-bottom: 40px;">

    <div class="container sm:px-28">
        {{-- section --}}
        <h2 class="intro-y text-3xl font-medium">
            Selamat Datang Di {{ ucwords(strtolower(getConfig('app_name'))) }}
        </h2>

        <div class="grid grid-cols-12 gap-6 mt-10">
            <div class="intro-y col-span-12 lg:col-span-4 mb-5">
                <div class="z-index-1">
                    <img src="{{asset('storage/'.getConfig('app_foto_kepsek'))}}" class="w-full border-rounded-md" alt="">
                </div>
                <div class="text-titles px-4 h-16">
                    <div class="block text-xl text-slate-100">Kepala Sekolah</div> 
                    <div class="block font-medium text-slate-100">{{ getConfig('app_kepsek') }}</div> 
                </div>
            </div>
            
            <div class="col-span-12 lg:col-span-8 sm:py-5 mb-5">
                <h2 class="text-2xl font-medium">Sambutan</h2>
                <div class="text-lg pt-2 pb-4">
                    {!! getConfig('app_sambutan_kepsek') !!}
                </div>
                <h2 class="text-2xl font-medium">Visi</h2>
                <div class="text-lg pt-2 pb-4">
                    {!! getConfig('app_visi') !!}
                </div>
                <h2 class="text-2xl font-medium">Misi</h2>
                <div class="text-lg pt-2 pb-4">
                    {!! getConfig('app_misi') !!}
                </div>
            </div>
        </div>
        {{-- end section --}}

        {{-- section --}}
        {{-- <div class="grid grid-cols-12 gap-6 mt-10">
            <div class="col-span-12 lg:col-span-4">
                <div class="report-box zoom-in">
                    <div class="box p-5 bg-gradient text-white">
                        <div class="text-3xl font-medium leading-8 mt-6">4.710</div>
                        <div class="text-base text-white mt-1">Item Sales</div>
                    </div>
                </div>
            </div>
            <div class="col-span-12 lg:col-span-4">
                <div class="report-box zoom-in">
                    <div class="box p-5 bg-gradient text-white">
                        <div class="text-3xl font-medium leading-8 mt-6">4.710</div>
                        <div class="text-base text-white mt-1">Item Sales</div>
                    </div>
                </div>
            </div>
            <div class="col-span-12 lg:col-span-4">
                <div class="report-box zoom-in">
                    <div class="box p-5 bg-gradient text-white">
                        <div class="text-3xl font-medium leading-8 mt-6">4.710</div>
                        <div class="text-base text-white mt-1">Item Sales</div>
                    </div>
                </div>
            </div>
        </div> --}}
        {{-- end section --}}

    </div>
</div>

@if ($news->count() > 6)
<div class="mb-10 mb-10" style="padding-top: 30px;padding-bottom: 00px;">
    <div class="container sm:px-28">
        <div class="intro-y flex items-center text-base text-slate-100 mt-2">
            <div class="ml-auto">
                <a href="{{route('portal', 'news')}}" class="flex items-center"> Tampilkan selengkapnya 
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>
        </div>
        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-9">
                <div class="intro-y grid grid-cols-12 box">
                    <div class="col-span-6 lg:col-span-4">
                        <div class="p-5">
                            <a href="{{route('portal', $news->first()->slug)}}" class="block font-medium text-base"> {{ cutTitle($news->first()->title) }} </a> 
                            <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news->first()->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news->first()->createdBy->name }}</div>
                            <div class="text-slate-600 dark:text-slate-500 m-hide mt-2">{!! cutDescription($news->first()->description, 50, route('portal', $news->first()->slug)) !!}</div>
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
                                <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[1]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[1]->createdBy->name }}</div>
                                <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[1]->description, 10, route('portal', $news[1]->slug)) !!} </div>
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
                    <a href="{{route('portal', $news[2]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[2]->title) }}</a> 
                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[2]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[2]->createdBy->name }}</div>
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[2]->description, 17, route('portal', $news[2]->slug)) !!} </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $news[3]->thumbnail_url }}">
                    </div>
                    <a href="{{route('portal', $news[3]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[3]->title) }}</a> 
                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[3]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[3]->createdBy->name }}</div>
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[3]->description, 17, route('portal', $news[3]->slug)) !!} </div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $news[4]->thumbnail_url }}">
                    </div>
                    <a href="{{route('portal', $news[4]->slug)}}" class="block font-medium text-base mt-5">{{ cutTitle($news[4]->title) }}</a>
                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[4]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[4]->createdBy->name }}</div> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2"> {!! cutDescription($news[4]->description, 17, route('portal', $news[4]->slug)) !!} </div>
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
                                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[5]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[5]->createdBy->name }}</div>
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
                                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($news[6]->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $news[6]->createdBy->name }}</div>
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

@foreach ($section as $item)
    @if ($item->menu->beritaKategori->count() > 0)
        @if ($item->is_background)
            @php $bg = 'bg-gradient bg-sketsa mb-10 mb-10 text-white'; @endphp
        @else
            @php $bg = 'mb-10 mb-10'; @endphp
        @endif

        <div class="{{$bg}}" style="padding-top: 30px;padding-bottom: 80px;">
            <div class="container sm:px-28">
                <h2 class="intro-y text-3xl font-medium mt-10">
                    {{ $item->title }}
                </h2>
                <div class="intro-y flex items-center text-base text-slate-100 mt-2">
                    <div class="mr-auto">
                        {{ $item->description }}
                    </div>
                    <div>
                        <a href="{{route('portal', $item->menu->name)}}" class="flex items-center"> Tampilkan selengkapnya 
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </div>
                </div>
                <div class="intro-y grid grid-cols-12 gap-6 mt-5">
                    @foreach ($item->menu->beritaKategori as $value)
                        @if ($value->berita)
                            @if ($item->is_background)
                            <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $value->berita->thumbnail_url }}">
                                </div>
                                <div class="text-titles px-4 h-16">
                                    <a href="{{ route('portal', $value->berita->slug) }}" class="block font-medium text-slate-100 mt-5"> {{ cutTitle($value->berita->title, 10) }} </a> 
                                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($value->berita->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $value->berita->createdBy->name }}</div>
                                </div>
                            </div>
                            @else
                            <div class="intro-y col-span-6 md:col-span-6 xl:col-span-3 box">
                                <div class="p-5">
                                    <div class="h-40 2xl:h-56 image-fit">
                                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $value->berita->thumbnail_url }}">
                                    </div>
                                    <a href="{{ route('portal', $value->berita->slug) }}" class="block font-medium text-base mt-5"> {{ cutTitle($value->berita->title , 10) }} </a> 
                                    <div class="text-slate-500 text-xs sm:text-sm">{{ Carbon\Carbon::parse($value->berita->created_at)->translatedFormat('d F Y') . ' , Dibuat Oleh : ' . $value->berita->createdBy->name }}</div>
                                    <div class="text-slate-600 dark:text-slate-500 m-hide mt-2"> {!!  cutDescription($value->berita->description, 30, route('portal', $value->berita->slug)) !!} </div>
                                </div>
                            </div>
                            @endif
                        @endif
                    @endforeach
        
                </div>
            </div>
        </div>
    @endif
@endforeach

<!-- BEGIN: Content prestasi -->
<div class="container sm:px-28 mb-10">
    <div class="content content-p-0">

        {{-- section  galeri kegiatan--}}
        @if ($cerita->count() > 0)
            <h2 class="intro-y text-3xl font-medium mt-20 pt-10 text-center">
                Cerita Alumni
            </h2>
            <div class="intro-y text-base text-slate-100 mt-2 text-center">
                Pengalaman beberapa alumni terbaik kami
            </div>
            <div class="carousel-cerita-alumni">
                @foreach ($cerita as $item)
                <div class="">
                    <div class="p-5">
                        <div class="zoom-in box p-8 text-lg">
                            <div class="flex items-center mb-4">
                                <img alt="Midone - HTML Admin Template" class="rounded-full w-10 h-10" src="{{asset('storage/avatar/user.png')}}">
                                <div class="ml-3 mr-auto">
                                    <a href="" class="font-medium"> {{ $item->nama }} </a> 
                                    <div class="text-xs mt-0.5"> Alumni {{ $item->tahun }} </div>
                                </div>
                            </div>
                            {{ $item->cerita }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
        {{-- end section galeri kegiatan --}}


        {{-- lokasi sekolah --}}
        <h2 id="maps" class="intro-y text-3xl font-medium mt-20 pt-10 text-center">
            Lokasi Sekolah
        </h2>
        <div class="intro-y text-base text-slate-100 mt-2 text-center">
            Terletak di lokasi strategis, sekolah kami memberikan akses mudah kepada siswa-siswa kami untuk mendapatkan pendidikan berkualitas.
        </div>
        <div class="grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 md:col-span-12 xl:col-span-12">
                <div class="box p-5"> 
                    {!! getConfig('app_embed_map') !!}
                </div>
            </div>
        </div>
        {{-- lokasi sekolah --}}
    </div>
</div>
<!-- END: Content prestasi --> 
@endsection