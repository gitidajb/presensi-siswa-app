{{-- Isi dropdown akun (dipakai header desktop & mobile) --}}
<ul class="dropdown-content">
    <li class="user-menu__head">
        <img class="user-menu__avatar" alt="" src="{{ Auth::user()->avatar_url }}">
        <div>
            <strong>{{ Auth::user()->name }}</strong>
            <small>{{ Auth::user()->position ?: optional(Auth::user()->role)->name }}</small>
        </div>
    </li>
    <li><hr class="dropdown-divider"></li>
    <li>
        <a href="{{ route('profile') }}" class="dropdown-item">
            <i data-lucide="user-round"></i> Profil saya
        </a>
    </li>
    <li>
        <a href="{{ route('logout') }}" class="dropdown-item dropdown-item--danger"
            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i data-lucide="log-out"></i> Keluar
        </a>
    </li>
</ul>
