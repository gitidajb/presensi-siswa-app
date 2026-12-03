{{-- Sidebar desktop. Gaya: public/assets/css/admin-theme.css --}}
<nav class="side-nav" aria-label="Menu utama">
    @php
        $flat = \App\Support\Rbac::useFlatMenu();
    @endphp

    <a href="{{ route('home') }}" class="side-brand" title="{{ getConfig('app_name') }}">
        <img class="side-brand__logo" alt="" src="{{ asset('storage/' . getConfig('app_logo')) }}">
        <span class="side-brand__text">
            <strong>{{ getConfig('app_name') }}</strong>
            <small>{{ optional(auth()->user()->role)->name }}</small>
        </span>
    </a>

    <div class="side-scroll">
        @foreach (mainMenu() as $section)
            {{-- Hanya menu yang boleh dilihat user; seksi kosong tidak ditampilkan --}}
            @php($visibleItems = \App\Support\Rbac::visibleItems($section['items'] ?? []))
            @continue(count($visibleItems) === 0)

            {{-- SATU SEKSI = SATU <ul> (judul seksi + menu-menunya di dalam ul yang sama) --}}
            <ul class="side-nav__section">
                @if (!$flat && !empty($section['section']))
                    <li class="side-nav__divider">
                        <span class="nav-section-label">{{ $section['section'] }}</span>
                    </li>
                @endif

                {{-- ITEM / GROUP (rekursif, mendukung dropdown di dalam dropdown) --}}
                @foreach ($visibleItems as $menu)
                    @include('layouts.partials.sidebar-item', ['menu' => $menu, 'depth' => 0])
                @endforeach
            </ul>
        @endforeach
    </div>
</nav>
