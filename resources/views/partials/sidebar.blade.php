<aside id="layout-menu" class="layout-menu menu-vertical menu">
    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <i class="icon-base ti tabler-atom text-primary icon-28px" aria-hidden="true"></i>
            <span class="app-brand-text demo menu-text fw-bold ms-2">MCAI</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link ms-auto" aria-label="Menüyü değiştir">
            <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
            <i class="icon-base ti tabler-x d-block d-xl-none"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a href="{{ route('dashboard') }}" class="menu-link" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="menu-icon icon-base ti tabler-layout-dashboard" aria-hidden="true"></i>
                <span>Genel Bakış</span>
            </a>
        </li>
        <li class="menu-item {{ request()->routeIs('simulation-lab') ? 'active' : '' }}">
            <a href="{{ route('simulation-lab') }}" class="menu-link" @if(request()->routeIs('simulation-lab')) aria-current="page" @endif>
                <i class="menu-icon icon-base ti tabler-flask" aria-hidden="true"></i>
                <span>Simülasyon Laboratuvarı</span>
            </a>
        </li>
        <li class="menu-item {{ request()->routeIs('model-data') ? 'active' : '' }}">
            <a href="{{ route('model-data') }}" class="menu-link" @if(request()->routeIs('model-data')) aria-current="page" @endif>
                <i class="menu-icon icon-base ti tabler-database" aria-hidden="true"></i><span>Model ve Veri</span>
            </a>
        </li>
        @foreach(['tabler-archive' => 'Senaryo Arşivi'] as $icon => $label)
            <li class="menu-item disabled">
                <span class="menu-link" aria-disabled="true" title="Hazırlanıyor">
                    <i class="menu-icon icon-base ti {{ $icon }}" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                </span>
            </li>
        @endforeach
    </ul>
</aside>
