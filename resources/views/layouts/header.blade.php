{{--
    Header admin (dapuradmin).
    - Mobile (< 768px)  : app bar + drawer menu (.mobile-menu)
    - Desktop (>= 768px): top bar yang menempel di kolom konten (.topbar)
    Semua gaya ada di public/assets/css/admin-theme.css (jangan menambah <style> di sini).
--}}
@php
    $authUser  = Auth::user();
    $roleName  = optional($authUser->role)->name;
    $pageTitle = segments();
    $appLogo   = asset('storage/' . getConfig('app_logo'));
    $appName   = getConfig('app_name');

    // Konteks akademik aktif (opsional; tidak boleh merusak halaman bila tabel belum ada)
    $ctxYear = $ctxSemester = null;
    try {
        $ctxYear     = \App\Models\Sys\AcademicYear::where('status', 'Active')->value('name');
        $ctxSemester = \App\Models\Sys\Semester::where('status', 'Active')->value('name');
    } catch (\Throwable $e) {
    }
@endphp

<!-- BEGIN: Mobile Menu -->
<header class="mobile-menu md:hidden">
    <div class="mobile-menu-bar">
        <button type="button" class="icon-btn mobile-menu-toggler" aria-label="Buka menu" aria-expanded="false">
            <i data-lucide="menu"></i>
        </button>

        <a href="{{ route('home') }}" class="m-brand">
            <img alt="Logo {{ $appName }}" src="{{ $appLogo }}">
            <span>{{ $appName }}</span>
        </a>

        <div class="dropdown user-menu">
            <button type="button" class="dropdown-toggle user-chip user-chip--compact" aria-expanded="false"
                data-tw-toggle="dropdown" aria-label="Menu akun">
                <img class="user-chip__avatar" alt="" src="{{ $authUser->avatar_url }}">
            </button>
            <div class="dropdown-menu w-60">
                @include('layouts.partials.user-menu-content')
            </div>
        </div>
    </div>

    <div class="scrollable">
        {{-- Kepala drawer + tombol tutup --}}
        <div class="drawer-head">
            <a href="{{ route('home') }}" class="side-brand">
                <img class="side-brand__logo" alt="" src="{{ $appLogo }}">
                <span class="side-brand__text">
                    <strong>{{ $appName }}</strong>
                    <small>{{ $roleName }}</small>
                </span>
            </a>
            <button type="button" class="icon-btn mobile-menu-toggler sidebar-toggle-btn sidebar-close-btn"
                aria-label="Tutup menu">
                <i data-lucide="x"></i>
            </button>
        </div>

        @foreach (mainMenu() as $section)
            {{-- Hanya menu yang boleh dilihat user; seksi kosong tidak ditampilkan --}}
            @php($visibleItems = \App\Support\Rbac::visibleItems($section['items'] ?? []))
            @continue(count($visibleItems) === 0)

            {{-- SATU SEKSI = SATU <ul> (judul seksi + menu-menunya di dalam ul yang sama) --}}
            <ul class="scrollable__content">
                @if (!empty($section['section']))
                    <li class="menu__divider">
                        <span class="nav-section-label">{{ $section['section'] }}</span>
                    </li>
                @endif

                {{-- ITEM / GROUP (rekursif, mendukung dropdown di dalam dropdown) --}}
                @foreach ($visibleItems as $menu)
                    @include('layouts.partials.mobile-menu-item', ['menu' => $menu, 'depth' => 0])
                @endforeach
            </ul>
        @endforeach
    </div>
</header>
<!-- END: Mobile Menu -->

<!-- BEGIN: Top Bar (desktop) -->
<header class="topbar">
    <div class="topbar__left">
        <button type="button" class="icon-btn" data-sidebar-desktop-toggle aria-pressed="false"
            aria-label="Ciutkan atau lebarkan sidebar">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-panel-left preview-icon"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/></svg>
        </button>

        <nav aria-label="breadcrumb" class="crumbs">
            <ol>
                <li><a href="{{ route('home') }}">{{ $roleName }}</a></li>
                <li aria-current="page">{{ $pageTitle }}</li>
            </ol>
        </nav>
    </div>

    <div class="topbar__right">
        @if ($ctxYear)
            <div class="ctx-chip" title="Tahun akademik aktif">
                <span class="ctx-chip__icon"><i data-lucide="calendar-days"></i></span>
                <span class="ctx-chip__text">
                    <strong>{{ $ctxYear }}</strong>
                    @if ($ctxSemester)
                        <small>{{ $ctxSemester }}</small>
                    @endif
                </span>
            </div>
        @endif

        <div class="date-chip">
            <i data-lucide="clock-3"></i>
            <span>{{ \Carbon\Carbon::now()->translatedFormat('l, j F Y') }}</span>
        </div>

        <div class="dropdown user-menu">
            <button type="button" class="dropdown-toggle user-chip" aria-expanded="false" data-tw-toggle="dropdown">
                <img class="user-chip__avatar" alt="" src="{{ $authUser->avatar_url }}">
                <span class="user-chip__meta">
                    <strong>{{ $authUser->name }}</strong>
                    <small>{{ $authUser->position ?: $roleName }}</small>
                </span>
                <i data-lucide="chevron-down" class="user-chip__caret"></i>
            </button>
            <div class="dropdown-menu w-64">
                @include('layouts.partials.user-menu-content')
            </div>
        </div>
    </div>
</header>
<!-- END: Top Bar -->

{{-- Satu form logout untuk desktop & mobile (sebelumnya id ganda) --}}
<form id="logout-form" action="{{ route('logout') }}" method="POST" hidden>
    @csrf
</form>
