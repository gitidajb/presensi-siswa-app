<!DOCTYPE html>
<html lang="en" class="light">
    <head>
        <meta charset="utf-8">
        <link href="{{asset('storage/'.getConfig('app_favicon'))}}" rel="shortcut icon">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Enigma admin is super flexible, powerful, clean & modern responsive tailwind admin template with unlimited possibilities.">
        <meta name="keywords" content="admin template, Enigma Admin Template, dashboard template, flat admin template, responsive admin template, web app">
        <meta name="author" content="LEFT4CODE">
        <title> {{ getConfig('app_name') }} | Login </title>
        <link rel="stylesheet" href="{{asset('dist/css/app.css')}}" />
        @if(getConfig('app_bg_color'))
            @php
                $bg_color = getConfig('app_bg_color');
            @endphp
            <style>
                :root {
                    --color-blue : {{ $bg_color }};
                    --color-blue-replace : {{ $bg_color }};
                    --ds-primary-rgb: {{ $bg_color }};
                    --color-primary: {{ $bg_color }};
                }
            </style>
        @endif
    </head>
    <!-- END: Head -->
    <body class="login">
        <div class="container sm:px-10">
            <div class="block xl:grid grid-cols-2 gap-4">
                <!-- BEGIN: Login Info -->
                <div class="hidden xl:flex flex-col min-h-screen">
                    <a href="" class="-intro-x flex items-center pt-5">
                        <img alt="Midone - HTML Admin Template" class="w-6" src="{{ asset('storage/' . getConfig('app_logo')) }}">
                        <span class="text-white text-lg ml-3"> {{ getConfig('app_name') }} </span> 
                    </a>
                    <div class="my-auto">
                        @if($heroImageUrl = \App\Models\Ppdb\Setting::resolveUrl($settings['hero_image'] ?? null))
                            <img src="{{ $heroImageUrl }}" alt="Siswa aktif" class="-intro-x w-1/2 -mt-16" onerror="this.style.display='none'">
                        @endif
                        {{-- <img alt="Siswa aktif" onerror="this.style.display='none'" class="-intro-x w-1/2 -mt-16" src="{{asset('storage/' . getHero())}}"> --}}
                        <div class="-intro-x text-white font-medium text-4xl leading-tight mt-10">
                            Satu langkah lagi untuk
                            <br>
                            masuk ke akun Anda.
                        </div>
                        <div class="-intro-x mt-5 text-lg text-white text-opacity-70 dark:text-slate-400">Kelola Lembaga Anda di satu tempat.</div>
                    </div>
                </div>
                <!-- END: Login Info -->
                <!-- BEGIN: Login Form -->
                <div class="h-screen xl:h-auto flex py-5 xl:py-0 my-10 xl:my-0">
                    <div class="my-auto mx-auto xl:ml-20 bg-white dark:bg-darkmode-600 xl:bg-transparent px-5 sm:px-8 py-8 xl:p-0 rounded-md shadow-md xl:shadow-none w-full sm:w-3/4 lg:w-2/4 xl:w-auto">
                        <form method="POST" action="{{ route('login') }}">
                        @csrf
                            <h2 class="intro-x font-bold text-2xl xl:text-3xl text-center xl:text-left">
                                Sign In
                            </h2>
                            <div class="intro-x mt-2 text-slate-400 xl:hidden text-center">Satu langkah lagi untuk masuk ke akun Anda. <br>Kelola Lembaga Anda di satu tempat.</div>
                            <div class="intro-x mt-8">
                                <input id="email" type="text" class="intro-x login__input form-control py-3 px-4 block @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                <input id="password" type="password" class="intro-x login__input form-control py-3 px-4 block mt-4 @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            <div class="intro-x mt-5 xl:mt-8 text-center xl:text-left">
                                <button class="btn btn-primary py-3 px-4 w-full xl:w-32 xl:mr-3 align-top">Login</button>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- END: Login Form -->
            </div>
        </div>
        
        <!-- BEGIN: JS Assets-->
        <script src="{{asset('dist/js/app.js')}}"></script>
        <!-- END: JS Assets-->
    </body>
</html>