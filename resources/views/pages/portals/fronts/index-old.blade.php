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
        background-image: linear-gradient(to top, rgba(var(--color-blue),0.5), rgba(var(--color-blue),0.01)) !important;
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
    <div class="bg-gradients"></div>
    {{-- slider --}}
    <div class="content">
        <div class="grid text-center carousel grid-cols-12">
            @foreach ($berita as $item)
            <div class="col-span-6 pl-5 py-5">
                <div class="ima">
                    <div class="h-[420px] before:block before:absolute before:w-full before:h-full before:top-0 before:left-0 before:z-10 before:bg-gradient-to-t before:from-black/90 before:to-black/10 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-t-md" src="{{ asset('storage/'.$item->thumbnail) }}">
                        <div class="absolute bottom-0 text-left text-white px-5 pb-6 z-10"> 
                            <span class="bg-white/20 px-2 py-1 rounded">Electronic</span> 
                            <a href="{{ route('web', $item->slug) }}" class="block font-medium text-xl mt-3"> {{ $item->title }} </a> 
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    {{-- end slider --}}
</div>
<!-- END: Content -->


<div class="mb-10 mb-10" style="padding-top: 30px;padding-bottom: 80px;">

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
                    {{ getConfig('app_sambutan_kepsek') }}
                </div>
                <h2 class="text-2xl font-medium">Visi</h2>
                <div class="text-lg pt-2 pb-4">
                    {{ getConfig('app_visi') }}
                </div>
                <h2 class="text-2xl font-medium">Misi</h2>
                <div class="text-lg pt-2 pb-4">
                    {{ getConfig('app_misi') }}
                </div>
            </div>
        </div>
        {{-- end section --}}

        {{-- section --}}
        <div class="grid grid-cols-12 gap-6 mt-10">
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
        </div>
        {{-- end section --}}

    </div>
</div>


<div class="mb-10 mb-10" style="padding-top: 30px;padding-bottom: 80px;">
    <div class="container sm:px-28">
        {{-- section --}}
        <h2 class="intro-y text-3xl font-medium mt-10">
            Artikel
        </h2>
        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
            <!-- BEGIN: Blog Layout -->
            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-12.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">Popularised in the 1960s with the release of Letraset</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from 45 BC, making it over 20</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-5.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>
            
            <!-- END: Blog Layout -->
        </div>
        {{-- end section --}}
    </div>
</div>


    
<div class="bg-gradient bg-sketsa mb-10 mb-10 text-white" style="padding-top: 30px;padding-bottom: 80px;">
    <div class="container sm:px-28">
        <h2 class="intro-y text-3xl font-medium mt-10">
            Agenda 
        </h2>
        <div class="intro-y text-base text-slate-100 mt-2">
            Kegiatan Sekolah Teladan
        </div>
        <div class="grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-12.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-5.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>
        </div>
    </div>
</div>


<!-- BEGIN: Content prestasi -->
<div class="container sm:px-28 mb-10">

    <div class="content content-p-0">

        {{-- section --}}
        <h2 class="intro-y text-3xl font-medium mt-10">
            Prestasi
        </h2>
        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
            <!-- BEGIN: Blog Layout -->
            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-12.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">Popularised in the 1960s with the release of Letraset</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from 45 BC, making it over 20</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-5.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3 box">
                <div class="p-5">
                    <div class="h-40 2xl:h-56 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                    </div>
                    <a href="" class="block font-medium text-base mt-5">200 Latin words, combined with a handful of model sentences</a> 
                    <div class="text-slate-600 dark:text-slate-500 mt-2">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomi</div>
                </div>
            </div>
            
            <!-- END: Blog Layout -->
        </div>
        {{-- end section --}}

    </div>
</div>
<!-- END: Content prestasi -->

{{-- section daftar guru --}}
<div class="bg-gradient bg-sketsa mb-10 text-white" style="padding-top: 30px;padding-bottom: 80px;">
    <div class="container sm:px-28">
        <h2 class="intro-y text-3xl font-medium mt-10">
            Daftar Guru 
        </h2>
        <div class="intro-y text-base text-slate-100 mt-2">
            Daftar Guru Dan Staf
        </div>
        <div class="grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-12.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-5.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>

            <div class="intro-y col-span-12 md:col-span-6 xl:col-span-3">
                <div class="h-40 2xl:h-56 z-index-1 image-fit">
                    <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{asset('')}}dist/images/preview-8.jpg">
                </div>
                <div class="text-titles px-4 h-16">
                    <a href="" class="block font-medium text-slate-100 mt-5">Popularised in the 1960s with the release of Letraset</a> 
                </div>
            </div>
        </div>
    </div>
</div>
{{-- end section daftar guru --}}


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
