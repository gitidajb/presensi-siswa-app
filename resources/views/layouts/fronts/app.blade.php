<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="manifest" href="{{asset('manifests/manifest.json')}}">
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
            $getRegistrationOpenMenu = getRegistrationOpenMenu();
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
    <style>
        /* ===== Menu dropdown berbasis KLIK (bukan hover) ===== */
        /* Desktop: matikan show/hide saat hover, tampilkan hanya saat li diberi class dd-open */
        #top-nav ul li:hover > ul { display: none !important; }
        #top-nav ul li.dd-open > ul { display: block !important; }
        #top-nav li.has-dd > a { cursor: pointer; }
        #top-nav .top-menu__sub-icon { transition: transform .2s ease; }
        #top-nav li.dd-open > a .top-menu__sub-icon { transform: rotate(180deg); }

        /* Mobile: submenu hanya tampil saat li diberi class dd-open */
        .mobile-menu .scrollable__content li.has-dd > ul { display: none !important; }
        .mobile-menu .scrollable__content li.has-dd.dd-open > ul { display: block !important; }
        .mobile-menu .scrollable__content li.has-dd > a .top-menu__sub-icon { transition: transform .2s ease; margin-left: auto; }
        .mobile-menu .scrollable__content li.has-dd.dd-open > a .top-menu__sub-icon { transform: rotate(180deg); }
    </style>
    @yield('css')

</head>
<body id="mody" class="body-light">
    @php
        Carbon\Carbon::setLocale('id');
    @endphp
    <script>
        var mode = localStorage.getItem('mode');
        var body = document.getElementById("mody");
        
        if (mode) {
            if (mode == 'dark') {
                body.classList.remove("body-ligh");
                body.classList.add("body-dark");
            } else {
                body.classList.remove("body-dark");
                body.classList.add("body-light");
            }
        } else {
            body.classList.remove("body-dark");
            body.classList.add("body-light");
        }
    </script>
    {{-- medsos --}}
    <div class="container sm:px-28">
        <div class="p-2 mb-3 flex">
            <div class="mr-auto flex">
                @if (getConfig('app_phone'))
                    <a href="tel:{{getConfig('app_phone')}}" class="flex mr-6">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-5 h-5 lucide-phone-call"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/><path d="M14.05 2a9 9 0 0 1 8 7.94"/><path d="M14.05 6A5 5 0 0 1 18 10"/></svg>
                        <div class="ml-2 m-hide">
                            {{ getConfig('app_phone') }}
                        </div>
                    </a>
                @endif
                @if (getConfig('app_email'))
                    <a href="mailto:{{getConfig('app_email')}}?subject=Subject%20Here&body=Hello%20there!" class="flex">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-5 h-5 lucide-mail"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <div class="ml-2 m-hide">
                            {{ getConfig('app_email') }}
                        </div>
                    </a>
                @endif
            </div>

            <div class="flex">
                @foreach (medsos() as $item)
                    <a href="{{$item->link}}" target="_blank" class="ml-2 flex">  
                        <div class="icons"><img src="{{asset("storage/$item->icon")}}" class="w-5 h-5" alt="" srcset=""></div>
                        <div class="medsos ml-1 m-hide">{{$item->nama}}</div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- BEGIN: Top Menu -->
    <div id="top-nav" class="bg-gradient top-nav text-white" style="padding-top: 30px;padding-bottom: 10px;">
        <div class="container sm:px-28">
            <nav class="top-nav h-full flex">
                <a href="/" class="mr-auto flex">
                    <img src="{{ asset('storage/'.getConfig('app_logo')) }}" class="bg-white rounded-full" style="width: 50px;height:50px" alt="" srcset="">
                    <div class="ml-5 text-dark">
                        <div class="font-bold text-xl">
                            {{ getConfig('app_name') }}
                        </div>
                        <p class="">{{ getConfig('app_description') }}</p>
                    </div>
                </a>
                <ul class="p-0 ">
                    @foreach(PortalMenu() as $menu)
                        <li>
                            <a href="{{$menu->id == 1 ? '/' : url($menu->name)}}" class="top-menu">
                                <div class="top-menu__icon text-white"> {!! $menu->icons !!} </div>
                                <div class="top-menu__title text-white"> 
                                    {{ $menu->name }} 
                                    @if($menu->children->isNotEmpty())
                                        <i data-lucide="chevron-down" class="top-menu__sub-icon"></i>
                                    @endif
                                </div>
                            </a>
                            @if($menu->children->isNotEmpty())
                                <ul>
                                    @include('pages.portal.fronts.sub', ['children' => $menu->children])
                                </ul>
                            @endif
                        </li>
                    @endforeach
                    @if ($getRegistrationOpenMenu)
                        <li>
                            <a href="{{ route('ppdb.registration.create') }}" class="top-menu">
                                <div class="top-menu__title font-bold text-white">
                                    Pendaftaran Siswa Baru
                                </div>
                            </a>
                        </li>
                    @endif
                </ul>
                
            </nav>
        </div>
    </div>
    <!-- END: Top Menu -->

    <!-- BEGIN: Content -->
    <nav id="nav-mobile" class="nav-mobile px-2 flex">
        <a href="{{url('/')}}" class="py-2 flex">
            <img src="{{ asset('storage/'.getConfig('app_logo')) }}" class="bg-white rounded-full" style="width: 45px;height:45px" alt="" srcset="">
            <div class="ml-5 text-white">
                <div class="font-bold text-xl">
                    {{ getConfig('app_name') }}
                </div>
                <p class="">{{ getConfig('app_description') }}</p>
            </div>
        </a>
    </nav>
    


    @yield('content')



    <div class="bg-slate-900 bg-sketsa container-fluids container-footer text-white" style="padding-top: 30px;padding-bottom: 80px;">
        <div class="container sm:px-28">
            <div class="grid grid-cols-12 gap-10 mt-5">
                <div class="col-span-12 lg:col-span-4">
                    <h2 class="intro-y text-3xl font-medium mt-10">
                        {{ getConfig('app_name') }}
                    </h2>
                    <div class="intro-y text-base text-slate-100 mt-2">
                        {{ getConfig('app_tentang') }}
                    </div>
                </div>
                <div class="col-span-12 lg:col-span-4">
                    
                </div>
                <div class="col-span-12 lg:col-span-4">
                    <h2 class="intro-y text-3xl font-medium mt-10">
                        Alamat Kami
                    </h2>
                    <div class="intro-y text-base text-slate-100 mt-2">
                        {{ getConfig('app_address') }}
                    </div>
                    <div class="flex mt-5">
                        @foreach (medsos() as $item)
                            <a href="{{$item->link}}" target="_blank" class="mr-2 flex">  
                                <div class="icons"><img src="{{asset("storage/$item->icon")}}" class="w-5 h-5" alt="" srcset=""></div>
                                <div class="medsos ml-1 m-hide">{{$item->nama}}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="mobile-menu md:hidden">
        <div class="mobile-menu-bar">
            <a href="javascript:;" class="mobile-menu-toggler"> <i data-lucide="bar-chart-2" class="w-8 h-8 text-white transform -rotate-90"></i> </a>
        </div>
        <div class="scrollable">
            <a href="javascript:;" class="mobile-menu-toggler"> <i data-lucide="x-circle" class="w-8 h-8 text-white transform -rotate-90"></i> </a>
            <ul class="scrollable__content py-2">
                @foreach (PortalMenu() as $menu)
                    <li>
                        <a href="{{$menu->id == 1 ? '/' : url($menu->name)}}" class="menu">
                            <div class="menu__icon"> {!! $menu->icons !!} </div>
                            <div class="menu__title"> 
                                {{ $menu->name }} 
                                @if($menu->children->isNotEmpty())
                                    <i data-lucide="chevron-down" class="top-menu__sub-icon"></i>
                                @endif
                            </div>
                        </a>
                        @if($menu->children->isNotEmpty())
                            <ul>
                                @include('pages.portal.fronts.sub-mobile', ['children' => $menu->children])
                            </ul>
                        @endif
                    </li>
                @endforeach
                @if ($getRegistrationOpenMenu)
                    <li>
                        <a href="{{route('ppdb.registration.create')}}" class="menu">
                            <div class="menu__icon"> 
                                {{-- svg --}}
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="menu__title font-bold"> 
                                Pendaftaran Siswa Baru
                            </div>
                        </a>
                    </li>
                @endif

            </ul>
        </div>
    </div>
    <!-- END: Slide Over Content -->

    <div class="m-menu">
        <div class="grid {{ $getRegistrationOpenMenu ? 'grid-cols-10' : 'grid-cols-12' }} gap-10">
            <div class="{{ $getRegistrationOpenMenu ? 'col-span-2' : 'col-span-3' }} p-5">
                <a href="{{url('')}}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-6 h-6 lucide-warehouse"><path d="M22 8.35V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8.35A2 2 0 0 1 3.26 6.5l8-3.2a2 2 0 0 1 1.48 0l8 3.2A2 2 0 0 1 22 8.35Z"/><path d="M6 18h12"/><path d="M6 14h12"/><rect width="12" height="12" x="6" y="10"/></svg>
                </a>
            </div>
            <div class="{{ $getRegistrationOpenMenu ? 'col-span-2' : 'col-span-3' }} p-5">
                <a href="{{url('')}}#maps">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-6 h-6 lucide-map"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/></svg>
                </a>
            </div>
            @if ($getRegistrationOpenMenu)
                <div class="{{ $getRegistrationOpenMenu ? 'col-span-2' : 'col-span-3' }} text-center">
                    <a href="{{route('ppdb.registration.create')}}" class="btn btn-rounded btn-center mr-1 mb-2"> 
                        <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap preview-icon"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
                    </a>
                </div>
            @endif
            <div class="{{ $getRegistrationOpenMenu ? 'col-span-2' : 'col-span-3' }} p-5">
                <a href="#" id="link-light" onclick="$('body').addClass('body-dark').removeClass('body-light');$('#link-dark').removeClass('hide');$('#link-light').addClass('hide');localStorage.setItem('mode', 'dark');">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-6 h-6 lucide-moon-star"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9"/><path d="M20 3v4"/><path d="M22 5h-4"/></svg>
                </a>
                <a href="#" id="link-dark" onclick="$('body').removeClass('body-dark').addClass('body-light');$('#link-dark').addClass('hide');$('#link-light').removeClass('hide');localStorage.setItem('mode', 'light');" class="hide">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-6 h-6 lucide-sun-moon"><path d="M12 8a2.83 2.83 0 0 0 4 4 4 4 0 1 1-4-4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.3 17.7-1.4 1.4"/><path d="m19.1 4.9-1.4 1.4"/></svg>
                </a>
            </div>
            <div class="{{ $getRegistrationOpenMenu ? 'col-span-2' : 'col-span-3' }} p-5 text-right">
                <a href="javascript:;" class="mobile-menu-toggler">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-6 h-6 lucide-square-menu"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h10"/><path d="M7 12h10"/><path d="M7 16h10"/></svg>
                </a>
            </div>
        </div>
    </div>

    <div onclick="$('#switch-light').addClass('hide');$('#switch-dark').removeClass('hide');$('body').removeClass('body-dark').addClass('body-light');localStorage.setItem('mode', 'light');" id="switch-light"  class="dark-mode-switchers cursor-pointer shadow-md fixed bottom-0 right-0 box dark:bg-dark-2 border rounded-full w-40 h-12 flex items-center justify-center z-50 mb-10 mr-10">
        <div class="mr-4 text-slate-500">Dark Mode</div>
        <div class="dark-mode-switcher__toggle dark-mode-switcher__toggle--active border"></div>
    </div>

    <div onclick="$('#switch-light').removeClass('hide');$('#switch-dark').addClass('hide');$('body').addClass('body-dark').removeClass('body-light');localStorage.setItem('mode', 'dark');" id="switch-dark" class="hide dark-mode-switchers cursor-pointer shadow-md fixed bottom-0 right-0 box dark:bg-dark-2 border rounded-full w-40 h-12 flex items-center justify-center z-50 mb-10 mr-10">
        <div class="mr-4 text-slate-500">Dark Mode</div>
        <div class="dark-mode-switcher__toggle border"></div>
    </div>

    <script>
        var mode = localStorage.getItem('mode');
        var linkLight = document.getElementById("switch-dark");
        var linkDark = document.getElementById("switch-light");
        
        if (mode) {
            if (mode == 'dark') {
                linkLight.classList.add("hide");
                linkDark.classList.remove("hide");
            } else {
                linkLight.classList.remove("hide");
                linkDark.classList.add("hide");
            }
        } else {
            linkLight.classList.remove("hide");
            linkDark.classList.add("hide");
        }
    </script>

    <!-- BEGIN: JS Assets-->
    <script src="{{asset('dist/js/app.js')}}"></script>
    <script src="{{asset('dist/js/jquery-3.7.1.min.js')}}"></script>
    <!-- END: JS Assets-->
    @yield('js')
    <script>
        // Dropdown menu berbasis klik (desktop + mobile)
        (function() {
            var scopes = ['#top-nav', '.mobile-menu .scrollable__content'];

            // Tandai <li> yang punya submenu
            scopes.forEach(function(sel) {
                document.querySelectorAll(sel + ' li').forEach(function(li) {
                    var a = li.querySelector(':scope > a');
                    if (a && li.querySelector(':scope > ul')) {
                        li.classList.add('has-dd');
                        a.setAttribute('aria-haspopup', 'true');
                        a.setAttribute('aria-expanded', 'false');
                    }
                });
            });

            function setOpen(li, open) {
                li.classList.toggle('dd-open', open);
                var a = li.querySelector(':scope > a');
                if (a) a.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (!open) {
                    li.querySelectorAll('li.dd-open').forEach(function(x) { setOpen(x, false); });
                }
            }

            function closeAllDesktop(except) {
                document.querySelectorAll('#top-nav li.dd-open').forEach(function(li) {
                    if (!except || !li.contains(except)) setOpen(li, false);
                });
            }

            // Capture phase + stopImmediatePropagation: cegah handler bawaan template (hover / slide)
            document.addEventListener('click', function(e) {
                var a = e.target.closest('#top-nav li.has-dd > a, .mobile-menu .scrollable__content li.has-dd > a');
                if (a) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    var li = a.parentElement;
                    var open = !li.classList.contains('dd-open');
                    // Tutup saudara (accordion) pada level yang sama
                    Array.prototype.forEach.call(li.parentElement.children, function(sib) {
                        if (sib !== li && sib.classList.contains('dd-open')) setOpen(sib, false);
                    });
                    setOpen(li, open);
                    return;
                }
                // Klik di luar menu desktop = tutup semua
                if (!e.target.closest('#top-nav')) closeAllDesktop();
            }, true);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeAllDesktop();
            });

            // Buka otomatis cabang yang berisi halaman aktif (mobile)
            var path = location.pathname.replace(/\/$/, '');
            document.querySelectorAll('.mobile-menu .scrollable__content li.has-dd').forEach(function(li) {
                var hit = Array.prototype.some.call(li.querySelectorAll('ul a[href]'), function(l) {
                    try { return new URL(l.href).pathname.replace(/\/$/, '') === path; } catch (err) { return false; }
                });
                if (hit) setOpen(li, true);
            });
        })();
    </script>
    <script type="text/javascript">
        window.onscroll = function() {
            makeMenuSticky();
        };
        var menu = document.getElementById("nav-mobile");
        var menuTop = document.getElementById("top-nav");
        var sticky = menu.offsetTop;
        var stickyTop = menuTop.offsetTop;
        function makeMenuSticky() {

            if (window.pageYOffset - 100 >= sticky) {
                menu.classList.add("fixed");
            } else {
                menu.classList.remove("fixed");
            }
            if (window.pageYOffset - 100 >= stickyTop) {
                menuTop.classList.add("fixed");
            } else {
                menuTop.classList.remove("fixed");
            }
        }
    </script>
    
</body>
</html>