<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="manifest" href="{{asset('manifest/manifest.json')}}">
    <link href="{{asset('storage/'.getConfig('app_favicon'))}}" rel="shortcut icon">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Enigma admin is super flexible, powerful, clean & modern responsive tailwind admin template with unlimited possibilities.">
    <meta name="keywords" content="admin template, Enigma Admin Template, dashboard template, flat admin template, responsive admin template, web app">
    <meta name="author" content="LEFT4CODE">
    <title> @yield('title')</title>
    <link rel="stylesheet" href="{{asset('dist/css/app.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/css/apps.css')}}">
    @if(getConfig('app_bg_color'))
        @php
            $bg_color = getConfig('app_bg_color');
        @endphp
        <style>
            :root {
                --color-blue : {{ str_replace(' ',', ',$bg_color) }};
                --color-blue-replace : {{ $bg_color }};
                --ds-primary-rgb: {{ str_replace(' ',', ',$bg_color) }};
                --color-primary: {{ str_replace(' ',', ',$bg_color) }};
            }
        </style>
    @endif

    
    <style>
        .tom-select .ts-dropdown .option.active{
            --tw-bg-opacity: 1;
            background-color: rgb(var(--color-primary) / var(--tw-bg-opacity));
            --tw-text-opacity: 1;
            color: rgb(--color-slate-500 / var(--tw-text-opacity));
        }
    </style>
    @yield('css')

</head>
<body id="mody" class="body-light">
    @yield('content')
</body>
</html>
