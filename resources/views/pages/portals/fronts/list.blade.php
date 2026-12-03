@extends('layouts.fronts.app')

@section('title')
    @if ($berita)
        {{ $menu->name}}
    @else 
        404 Not Found
    @endif
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection

@section('content')
{{-- START: Content --}}
<div class="container mt-10 bg-sketsa h-full-vh sm:px-28 pb-10">
    <div class="content content-p-0">
        <h2 class="intro-y text-3xl font-medium mt-10">
            Daftar {{ $menu->name }}
        </h2>
        <div class="grid grid-cols-12 gap-6 mt-5">

            @forelse ($berita as $item)
                <div class="intro-y col-span-6 sm:col-md-6 md:col-span-6 xl:col-span-3">
                    <div class="h-40 2xl:h-56 z-index-1 image-fit">
                        <img alt="Midone - HTML Admin Template" class="rounded-md" src="{{ $item->thumbnail_url }}">
                    </div>
                    <div class="text-titles px-4 h-16">
                        <a href="{{ route('portal', $item->slug) }}" class="block font-medium text-slate-100 mt-5">
                            {{ $item->title }}    
                        </a> 
                    </div>
                </div>
            @empty
                <div class="intro-y col-span-12 sm:col-md-12">
                    <div class="error-page flex flex-col lg:flex-row items-center justify-center h-screen text-center lg:text-left">
                        <div class="-intro-x lg:mr-20">
                            <img alt="Midone - HTML Admin Template" class="h-48 lg:h-auto" src="{{asset('dist/images/error-illustration.svg')}}">
                        </div>
                        <div class="mt-10 lg:mt-0">
                            <div class="intro-x text-8xl font-medium">404</div>
                            <div class="intro-x text-xl lg:text-3xl font-medium mt-5">Oops. Halaman ini telah hilang.</div>
                            <div class="intro-x text-lg mt-3">Anda mungkin salah mengetik alamat atau halaman mungkin berpindah.</div>
                        </div>
                    </div>                
                </div>                
            @endforelse

            
        </div>
    </div>
</div>
<!-- END: Content --> 
@endsection