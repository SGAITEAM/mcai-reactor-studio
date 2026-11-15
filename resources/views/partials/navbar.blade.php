<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar" aria-label="Üst menü">
    <div class="layout-menu-toggle navbar-nav me-3 d-xl-none">
        <a class="nav-item nav-link px-0" href="javascript:void(0);" aria-label="Menüyü aç">
            <i class="icon-base ti tabler-menu-2 icon-md" aria-hidden="true"></i>
        </a>
    </div>
    <div class="navbar-nav-right d-flex align-items-center w-100">
        <span class="fw-semibold text-heading">Araştırma Paneli</span>
        <ul class="navbar-nav flex-row align-items-center gap-2 ms-auto">
            <li class="nav-item dropdown">
                <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" id="nav-theme" data-bs-toggle="dropdown" type="button" aria-label="Tema seç">
                    <i class="icon-base ti tabler-sun icon-22px theme-icon-active" aria-hidden="true"></i>
                    <span class="visually-hidden" id="nav-theme-text">Tema</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="nav-theme">
                    <li><button type="button" class="dropdown-item" data-bs-theme-value="light" aria-pressed="false"><i class="icon-base ti tabler-sun me-2" data-icon="sun"></i>Açık</button></li>
                    <li><button type="button" class="dropdown-item" data-bs-theme-value="dark" aria-pressed="false"><i class="icon-base ti tabler-moon-stars me-2" data-icon="moon-stars"></i>Koyu</button></li>
                </ul>
            </li>
            <li class="nav-item dropdown-user dropdown">
                <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" aria-label="Hesap menüsü">
                    <i class="icon-base ti tabler-user-circle icon-22px" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h2 class="dropdown-header">{{ auth()->user()->name }}</h2></li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profil</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit">Çıkış yap</button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
