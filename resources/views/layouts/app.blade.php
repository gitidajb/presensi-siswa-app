<!DOCTYPE html>

<html lang="id" class="light">
<!-- BEGIN: Head -->

<head>
    <meta charset="utf-8">
    <link rel="manifest" href="{{ asset('manifest_admin/manifest.json') }}">
    <link href="{{ asset('storage/' . getConfig('app_favicon')) }}" rel="shortcut icon">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Panel administrasi {{ getConfig('app_name') }}">
    <title> {{ getConfig('app_name') }} | @yield('title') </title>

    <!-- BEGIN: CSS Assets-->
    {{-- 1) Vendor / template dasar --}}
    <link rel="stylesheet" href="{{ asset('dist/css/app.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
    <link rel="stylesheet" href="{{ asset('library/sweetalert2/css/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/toastr.min.css') }}">

    {{-- 2) Font (jika offline otomatis memakai Roboto lokal / font sistem) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    {{-- 3) Warna brand dari pengaturan (hanya variabel, bukan aturan CSS) --}}
    @php
        $bg_color = getConfig('app_bg_color');
    @endphp
    @if ($bg_color)
        <style>
            :root {
                --color-blue: {{ $bg_color }} !important;
                --color-blue-replace: {{ $bg_color }} !important;
                --ds-primary-rgb: {{ $bg_color }} !important;
                --color-primary: {{ $bg_color }} !important;
            }
        </style>
    @endif

    {{-- 4) SATU-SATUNYA file gaya admin: sidebar, top bar, komponen, tabel, form, responsif.
            Dimuat setelah semua vendor di atas supaya tidak ditimpa, dan tidak ada <style> lain di layout. --}}
    <link rel="stylesheet"
        href="{{ asset('assets/css/admin-theme.css') }}?v={{ @filemtime(public_path('assets/css/admin-theme.css')) }}" />
    <!-- END: CSS Assets-->

    @yield('css')

    @include('layouts.partials.sidebar-head')
</head>
<!-- END: Head -->

<body class="app-body">
    @php
        Carbon\Carbon::setLocale('id');
    @endphp

    <a href="#main" class="skip-link">Lewati ke konten</a>

    @include('layouts.header')

    <div class="app-shell">
        <!-- BEGIN: Side Menu -->
        @include('layouts.sidebar')
        <!-- END: Side Menu -->

        <!-- BEGIN: Content -->
        <main id="main" class="app-main" tabindex="-1">
            @yield('content')
        </main>
        <!-- END: Content -->
    </div>

    <!-- BEGIN: Loading overlay -->
    <div id="loading" class="loading-container hide" role="status" aria-live="polite">
        <div class="loading-boder">
            <img src="{{ asset('storage/' . getConfig('app_logo')) }}" alt="Memuat">
        </div>
    </div>

    <div class="toastify toastify-error toastify-right hide toastify-top">
        <div class="toastify-content flex">
            <div class="ml-4 mr-4">
                <div class="font-medium text-danger">Error!</div>
                <div class="text-slate-500 mt-1 message-import"></div>
            </div>
        </div>
        <span onclick="$(this).parent().removeClass('on')" class="toast-close">✖</span>
    </div>

    <!-- BEGIN: Mobile bottom navigation -->
    <nav class="bottom-nav md:hidden" aria-label="Navigasi cepat">
        <a href="{{ route('home') }}" class="bottom-nav__item {{ request()->routeIs('home') ? 'is-active' : '' }}">
            <i data-lucide="layout-dashboard"></i><span>Beranda</span>
        </a>
        <a href="{{ route('std.student') }}"
            class="bottom-nav__item {{ request()->routeIs('std.student*') ? 'is-active' : '' }}">
            <i data-lucide="users"></i><span>Siswa</span>
        </a>
        <a href="{{ route('edu.student-violation') }}"
            class="bottom-nav__item {{ request()->routeIs('edu.student-violation*') ? 'is-active' : '' }}">
            <i data-lucide="file-text"></i><span>Pelanggaran</span>
        </a>
        <a href="{{ route('std.attendance') }}"
            class="bottom-nav__item {{ request()->routeIs('std.attendance*') ? 'is-active' : '' }}">
            <i data-lucide="calendar-check"></i><span>Kehadiran</span>
        </a>
        <button type="button" class="bottom-nav__item mobile-menu-toggler" aria-label="Buka menu">
            <i data-lucide="layout-grid"></i><span>Menu</span>
        </button>
    </nav>
    <!-- END: Mobile bottom navigation -->

    <!-- BEGIN: JS Assets-->
    @include('layouts.partials.sidebar-scripts')

    <script src="{{ asset('dist/js/app.js') }}"></script>
    <script src="{{ asset('dist/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('/assets/js/pdfmake.min.js') }}"></script>
    <script src="{{ asset('/assets/js/vfs_fonts.js') }}"></script>
    <script src="{{ asset('/assets/js/datatables.min.js') }}"></script>
    <script src="{{ asset('library/bootstrap/dist/js/bootstrap.min.js') }}"></script>

    <script src="{{ asset('library/selectric/public/jquery.selectric.min.js') }}"></script>
    <script src="{{ asset('library/sweetalert2/js/sweetalert2.all.min.js') }}"></script>
    {{-- <script src="{{ asset('assets/js/toastr_jquery.min.js') }}"></script> --}}
    <script src="{{ asset('assets/js/toastr.min.js') }}"></script>

    @yield('js')
    <script>
        $(document).ready(function() {

            // Toastify({ node: $("#failde-notification-content") .clone() .removeClass("hidden")[0], duration: -1, newWindow: true, close: true, gravity: "top", position: "right", stopOnFocus: true, }).showToast(); 

            $('#form-switch-lembaga').on('submit', function(e) {
                e.preventDefault();
                var data = new FormData(this);
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: new FormData(this),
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