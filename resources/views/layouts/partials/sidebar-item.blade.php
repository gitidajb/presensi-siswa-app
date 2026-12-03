{{--
    Partial rekursif untuk sidebar desktop.
    Param:
      $menu  : array menu (item biasa ATAU group yang punya 'items')
      $depth : kedalaman (0 = level teratas), default 0
    Group di dalam group cukup ditulis di mainMenu() sebagai
    ['type' => 'group', 'label' => ..., 'icon' => ..., 'items' => [...]]
--}}
@php
    $depth        = $depth ?? 0;
    $currentRoute = \Request::route()?->getName();
    $isGroup      = ($menu['type'] ?? null) === 'group' || isset($menu['items']);
    $isActive     = $isGroup ? menuIsActive($menu, $currentRoute) : false;
    // Parent yang diizinkan < 3 => tampil datar (tanpa dropdown / show-hide)
    $flat         = \App\Support\Rbac::useFlatMenu();
@endphp

@if (\App\Support\Rbac::canSeeMenu($menu))

@if (!$isGroup)

    {{-- MENU BIASA --}}
    <li>
        <a href="{{ route($menu['route']) }}" title="{{ $menu['label'] }}"
           class="side-menu {{ $currentRoute == $menu['route'] ? 'side-menu--active' : '' }}">

            <div class="side-menu__icon">
                {!! $menu['icon'] ?? '' !!}
            </div>

            <div class="side-menu__title">
                {{ $menu['label'] }}
            </div>

        </a>
    </li>

@elseif ($flat)

    {{-- MODE DATAR: judul parent + semua anak langsung tampil, tanpa dropdown --}}
    <li class="side-nav__divider side-nav__divider--flat depth-{{ min($depth, 3) }}">
        <span class="nav-section-label side-menu-flat-title">
            {{ $menu['label'] }}
        </span>
    </li>

    @foreach ($menu['items'] as $child)
        @include('layouts.partials.sidebar-item', ['menu' => $child, 'depth' => $depth + 1])
    @endforeach

@else

    {{-- DROPDOWN / GROUP (bisa di dalam group lain) --}}
    <li class="{{ $isActive ? 'side-menu--open' : '' }}">

        {{-- Highlight header hanya untuk group level teratas; pada sub-group cukup dibuka,
             agar yang ter-highlight hanya menu tujuan (leaf) yang sedang aktif --}}
        <a href="javascript:;" title="{{ $menu['label'] }}"
           class="side-menu {{ $isActive && $depth === 0 ? 'side-menu--active' : '' }}">

            <div class="side-menu__icon">
                {!! $menu['icon'] ?? '' !!}
            </div>

            <div class="side-menu__title">
                {{ $menu['label'] }}
                <div class="side-menu__sub-icon {{ $isActive ? 'transform rotate-180' : '' }}">
                    <i data-lucide="chevron-down"></i>
                </div>
            </div>

        </a>

        <ul class="{{ $isActive ? 'side-menu__sub-open' : '' }}">
            @foreach ($menu['items'] as $child)
                @include('layouts.partials.sidebar-item', ['menu' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>

    </li>

@endif

@endif
