{{--
    Partial rekursif untuk mobile menu (header).
    Param:
      $menu  : array menu (item biasa ATAU group yang punya 'items')
      $depth : kedalaman (0 = level teratas), default 0
--}}
@php
    $depth        = $depth ?? 0;
    $currentRoute = \Request::route()?->getName();
    $isGroup      = ($menu['type'] ?? null) === 'group' || isset($menu['items']);
    $isActive     = $isGroup ? menuIsActive($menu, $currentRoute) : false;
    $childClass   = $depth > 0 ? 'menu--child' : '';
    // Parent yang diizinkan < 3 => tampil datar (tanpa dropdown / show-hide)
    $flat         = \App\Support\Rbac::useFlatMenu();
@endphp

@if (\App\Support\Rbac::canSeeMenu($menu))

@if (!$isGroup)

    {{-- MENU BIASA --}}
    <li>
        <a href="{{ route($menu['route']) }}"
           class="menu {{ $childClass }} {{ $currentRoute == $menu['route'] ? 'menu--active' : '' }}">

            <div class="menu__icon">
                {!! $menu['icon'] ?? '' !!}
            </div>

            <div class="menu__title">
                {{ $menu['label'] }}
            </div>

        </a>
    </li>

@elseif ($flat)

    {{-- MODE DATAR: judul parent + semua anak langsung tampil, tanpa dropdown --}}
    <li class="menu__divider menu__divider--flat depth-{{ min($depth, 3) }}">
        <span class="nav-section-label">
            {{ $menu['label'] }}
        </span>
    </li>

    @foreach ($menu['items'] as $child)
        @include('layouts.partials.mobile-menu-item', ['menu' => $child, 'depth' => $depth + 1])
    @endforeach

@else

    {{-- GROUP / DROPDOWN (bisa di dalam group lain) --}}
    <li class="menu-group {{ $isActive ? 'menu-group--active menu--open' : '' }}">

        {{-- HEADER GROUP --}}
        <button type="button"
                class="menu {{ $childClass }} menu-group__toggle {{ $isActive && $depth === 0 ? 'menu--active' : '' }}">

            <div class="menu__icon">
                {!! $menu['icon'] ?? '' !!}
            </div>

            <div class="menu__title">
                {{ $menu['label'] }}
            </div>

            <div class="menu-group__arrow {{ $isActive ? 'transform rotate-180' : '' }}">
                <i data-lucide="chevron-down"></i>
            </div>

        </button>

        {{-- CHILD MENU --}}
        <ul class="menu-group__items"
            style="{{ $isActive ? 'display: block;' : 'display: none;' }}">
            @foreach ($menu['items'] as $child)
                @include('layouts.partials.mobile-menu-item', ['menu' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>

    </li>

@endif

@endif
