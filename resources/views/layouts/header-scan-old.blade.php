        <!-- BEGIN: Mobile Menu -->
        <div class="mobile-menu md:hidden">
            <div class="mobile-menu-bar">
                    <a href="#" data-tw-toggle="modal" data-tw-target="#switch-lembaga" class="flex mr-auto">
               
                    @if (isset(session('lembaga')->logo))
                        <img alt="Midone - HTML Admin Template" width="50px" style="border-radius:50%" src="{{asset('storage/'.lembaga()->logo)}}">
                    @else
                        <img alt="Midone - HTML Admin Template" width="50px" style="border-radius:50%" src="{{asset('assets/img/logo.png')}}">
                    @endif
                    <div class="text-xl font-medium text-white ml-3 mt-3">
                        {{ lembaga()->name }}
                    </div>
                </a>

                {{-- <a href="{{ route('home') }}" class="flex mr-auto">
                    <img alt="Midone - HTML Admin Template" width="50px" style="" class="bg-white rounded-full"  src="{{asset('assets/img/logo.png')}}">
                    <div class="text-xl font-medium text-white ml-3 mt-3">
                        {{ config('app.name') }}
                    </div>
                </a> --}}
                <a href="javascript:;" class="mobile-menu-toggler"> <i data-lucide="bar-chart-2" class="w-8 h-8 text-white transform -rotate-90"></i> </a>
            </div>
            <div class="scrollable">
                <a href="javascript:;" class="mobile-menu-toggler"> <i data-lucide="x-circle" class="w-8 h-8 text-white transform -rotate-90"></i> </a>

                <ul class="scrollable__content py-2">

                    @foreach (mainMenu() as $menu)
                        @if ($menu['route'])
                            <li>
                                <a href="{{ route($menu['route']) }}" class="menu {{ \Request::route()->getName() ==$menu['route'] ? 'menu--active' : '' }}">
                                    <div class="menu__icon"> {!! $menu['icon'] !!} </div>
                                    <div class="menu__title"> {{ $menu['lable'] }} </div>
                                </a>
                            </li>
                        @else
                            <li class="my-5 pl-5"> 
                                <span> {{ $menu['lable'] }} </span>
                            </li>
                        @endif
                    @endforeach
                    <li class="nav__devider my-6"></li>
                </ul>
            </div>
        </div>
        <!-- END: Mobile Menu -->



        <div class="top-bar-boxed h-[70px] md:h-[65px] z-[51] auto-hide border-b border-white/[0.08] mt-12 md:mt-0 -mx-3 sm:-mx-8 md:-mx-0 px-3 md:border-b-0 relative md:fixed md:inset-x-0 md:top-0 sm:px-8 md:px-10 md:pt-10 md:bg-gradient-to-b md:from-slate-100 md:to-transparent dark:md:from-darkmode-700">
            <div class="h-full flex items-center">
                <!-- BEGIN: Logo -->
                <a href="" class="logo -intro-x hidden md:flex xl:w-[200px] block">
                    @if (isset(session('lembaga')->logo))
                        <img alt="Midone - HTML Admin Template" width="80px" class="logo__1mage bg-white p-1" style="border-radius: 50px" src="{{asset('storage/'.lembaga()->logo)}}">
                    @else
                        <img alt="Midone - HTML Admin Template" width="80px" class="logo__1mage bg-white p-1" style="border-radius: 50px" src="{{asset('assets/img/logo.png')}}">
                    @endif
                    <span class="logo__text text-white text-xl font-medium mt-5 pt-2 ml-3"> {{ lembaga()->name }} </span>
                </a>
                {{-- <a href="{{ route('home') }}" class="logo -intro-x hidden md:flex xl:w-[200px] block">
                    <img alt="Midone - HTML Admin Template" width="80px" class="logo__1mage bg-white" style="border-radius: 50px" src="{{asset('assets/img/logo.png')}}">
                    <span class="logo__text text-white text-xl font-medium mt-5 pt-2 ml-3"> {{ config('app.name') }} </span>
                </a> --}}
                <!-- END: Logo -->
                <!-- BEGIN: Breadcrumb -->
                <nav aria-label="breadcrumb" class="-intro-x h-[45px] mr-auto">
                    <ol class="breadcrumb breadcrumb-light">
                        <li class="breadcrumb-item"><a href="#" data-tw-toggle="modal" data-tw-target="#switch-lembaga"> {{ lembaga()->name }} </a></li>
                        {{-- <li class="breadcrumb-item"><a href="#"> {{ auth()->user()->name }} </a></li> --}}
                        {{-- <li class="breadcrumb-item"><a href="#"> {{ (Auth::user()->role->id == 1) ? strtoupper(Auth::user()->role->name) : strtoupper(Auth::user()->role->name . ' ' . Auth::user()->ulp->code .' '. Auth::user()->ulp->name) }} </a></li> --}}
                        <li class="breadcrumb-item active" aria-current="page"> {{ segments() }} </li>
                    </ol>
                </nav>
                <!-- END: Breadcrumb -->
                <!-- BEGIN: Search -->
                <div class="intro-x relative mr-3 sm:mr-6">
                </div>
                <!-- END: Search -->
                <!-- BEGIN: Notifications -->
                <div class="intro-x dropdown dropdown-notification mr-4 hide sm:mr-6">
                    {{-- notification--bullet --}}
                    <div id="notification--bullet" class="dropdown-toggle notification dropdown-toggle-notification cursor-pointer" role="button" aria-expanded="false" data-tw-toggle="dropdown"> <i data-lucide="bell" class="notification__icon dark:text-slate-500"></i> </div>
                    <div class="notification-content pt-2 dropdown-menu">
                        <div class="notification-content__box dropdown-content" style="z-index: 889" id="notifications" count="0"></div>
                        <div class="cursor-pointer read-all text-center text-pending p-2 box pt-4" style="z-index: 888;margin-top: -10px">Tandai Semua Telah Dibaca</div>
                    </div>
                </div>
                <!-- END: Notifications -->
                <!-- BEGIN: Account Menu -->
                <div class="intro-x dropdown w-8 h-8">
                    <div class="dropdown-toggle w-8 h-8 rounded-full overflow-hidden shadow-lg image-fit zoom-in scale-110" role="button" aria-expanded="false" data-tw-toggle="dropdown">
                        <img alt="Midone - HTML Admin Template" src="{{ asset('storage/'.Auth::user()->avatar)}}">
                    </div>
                    <div class="dropdown-menu w-56">
                        <ul class="dropdown-content bg-blue/80 before:block before:absolute before:bg-black before:inset-0 before:rounded-md before:z-[-1] text-white">
                            <li class="p-2">
                                <div class="font-medium">{{Auth::user()->name}}</div>
                                <div class="text-xs text-white/60 mt-0.5 dark:text-slate-500">{{ Auth::user()->position }}</div>
                            </li>
                            <li>
                                <hr class="dropdown-divider border-white/[0.08]">
                            </li>
                            <li>
                                <a href="{{route('profile')}}" class="dropdown-item hover:bg-white/5"> <i data-lucide="user" class="w-4 h-4 mr-2"></i> Profile </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider border-white/[0.08]">
                            </li>
                            <li>
                                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item hover:bg-white/5"> <i data-lucide="toggle-right" class="w-4 h-4 mr-2"></i> Logout </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                    @csrf
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
                <!-- END: Account Menu -->
            </div>
        </div>





        <div id="switch-lembaga" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="intro-y box">
                        <div id="input" class="p-5">
                            <div class="flex flex-col sm:flex-row items-center pb-5">
                                <h2 class="font-medium text-base mr-auto">
                                  Beralih ke lembaga
                                </h2>
                            </div>
                            <form action="{{ route('switch-lembaga') }}" id="form-switch-lembaga" method="post">
                                @csrf
                                <div class="preview">
                                  <div class="">
                                      <label for="input-add-lembaga"></label>
                                      <select name="lembaga" class="form-control" id="input-add-lembaga">
                                        @foreach (lembaga('all') as $item)
                                            <option {{ (lembaga()->name == $item->name) ? 'selected' : ''}} value="{{ $item->id }}"> {{ $item->name }} </option>
                                        @endforeach
                                      </select>
                                  </div>
                                  <div class="mt-3">
                                      <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                      <button type="submit" class="btn btn-add btn-custom-warning w-24"> Simpan </button>
                                  </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>