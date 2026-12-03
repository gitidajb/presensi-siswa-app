@extends('layouts.fronts.app')

@section('title')
    404 Not Found
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection

@section('content')
{{-- START: Content --}}
<div class="bg-sketsa h-full-vh sm:px-28 pb-10">
    <div class="container">
        <!-- BEGIN: Error Page -->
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
        <!-- END: Error Page -->
    </div>
</div>
<!-- END: Content --> 
@endsection
