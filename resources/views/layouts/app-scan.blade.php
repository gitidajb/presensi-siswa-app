<!DOCTYPE html>

<html lang="en" class="light">
    <!-- BEGIN: Head -->
    <head>
        <meta charset="utf-8">
        <link rel="manifest" href="{{asset('manifest/manifest.json')}}">
        <link href="{{asset('assets/img/logo.png')}}" rel="shortcut icon">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Enigma admin is super flexible, powerful, clean & modern responsive tailwind admin template with unlimited possibilities.">
        <meta name="keywords" content="admin template, Enigma Admin Template, dashboard template, flat admin template, responsive admin template, web app">
        <meta name="author" content="LEFT4CODE">
        <title> {{ config('app.name') }} - @yield('title') </title>
        <!-- BEGIN: CSS Assets-->
        <link rel="stylesheet" href="{{asset('dist/css/app.css')}}" />
        <!-- END: CSS Assets-->
        <style>.hide{display: none;}.table-responsive{overflow-y: auto;}.table-responsive table tr td, .table-responsive table tr th{white-space: nowrap;}</style>
        @yield('css')
        @if (session('lembaga'))
            @if (session('lembaga')->background)
                <style>
                    .top-bar-boxed:after{
                        background-color: {{session('lembaga')->background}};
                        color : {{session('lembaga')->text_color}};
                    }
                    .top-bar-boxed:before{
                        opacity: 0.6;
                        background-color: {{session('lembaga')->background}};
                    }
                    .dropdown-menu .dropdown-content {
                        background-color: {{session('lembaga')->background}};
                        color : {{session('lembaga')->text_color}};
                    }
                    @media (max-width: 768px){
                        body,
                        .mobile-menu .scrollable, 
                        .mobile-menu,
                        .top-bar-boxed{
                            background-color: {{session('lembaga')->background}};
                            color : {{session('lembaga')->text_color}};
                        }
                    }
                </style>
            @endif
        @endif
        <style>
            .auto-hide{
                display: none;
            }
            @media (min-width: 640px) {
                .auto-hide{
                    display: block;
                }
            }
        </style>

    </head>
    <!-- END: Head -->
    <body class="py-5 md:py-0">

        @include('layouts.header-scan')
        <!-- BEGIN: Top Bar -->
        
        <!-- END: Top Bar -->
        <div class="flex overflow-hidden mt-5">
            <!-- BEGIN: Side Menu -->

            {{-- @include('layouts.sidebar') --}}

            <!-- END: Side Menu -->
            <!-- BEGIN: Content -->
            @yield('content')
            <!-- END: Content -->
        </div>
        <!-- BEGIN: Dark Mode Switcher-->

        <!-- END: Dark Mode Switcher-->
        
        <!-- BEGIN: JS Assets-->
        
        {{-- <script src="https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/markerclusterer.js"></script>
        <script src="https://maps.googleapis.com/maps/api/js?key=["your-google-map-api"]&libraries=places"></script> --}}
        <script src="{{asset('dist/js/app.js')}}"></script>
        <script src="{{asset('dist/js/jquery-3.7.1.min.js')}}"></script>
        <script src="{{asset('/assets/js/pdfmake.min.js')}}"></script>
        <script src="{{asset('/assets/js/vfs_fonts.js')}}"></script>
        <script src="{{asset('/assets/js/datatables.min.js')}}"></script>
        @yield('js')
        <script>
            $(document).ready(function(){
                $('#form-switch-lembaga').on('submit', function(e){
                    e.preventDefault();
                    var data = new FormData(this);
                    $.ajax({
                        url: $(this).attr('action'),
                        type: 'POST',
                        data:  new FormData(this),
                        processData: false,
                        contentType: false,  
                        cache: false,
                        beforeSend: function() {
                            $('#loading').removeClass('hide');
                        },
                        success: function(data) {
                            $('#loading').addClass('hide');
                            location.reload();
                        }
                    })
                })
            })
        </script>
        <!-- END: JS Assets-->
    </body>
</html>