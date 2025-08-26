<!-- Menu -->

<aside id="layout-menu" class="layout-menu menu-vertical menu">
    <div class="app-brand demo">
      <a href="/dashboard" class="app-brand-link">
        <span class="app-brand-logo demo">
          <span class="text-primary">
              <img src="/img/app-logo.png" alt="MenuMood" width="32" height="32" />
          </span>
        </span>
        <span class="app-brand-text demo menu-text fw-bold ms-3">MenuMood</span>
      </a>

      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
        <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
        <i class="icon-base ti tabler-x d-block d-xl-none"></i>
      </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
      <li class="menu-item {{ request()->is('dashboard') ? 'active' : '' }}">
        <a href="{{ url('/dashboard') }}" class="menu-link">
          <i class="menu-icon ti tabler-smart-home"></i>
          <div>Dashboard</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
          <i class="menu-icon ti tabler-chef-hat"></i>
          <div>Ürün Yönetimi</div>
        </a>
        <ul class="menu-sub">
          <li class="menu-item">
            <a href="app-academy-dashboard.html" class="menu-link">
              <div>Ürünler</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="app-academy-course.html" class="menu-link">
              <div>Alt Ürün Girişi</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="app-academy-course-details.html" class="menu-link">
              <div>Alt Ürün Tanımlama</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              {{-- <i class="menu-icon fa-solid fa-rocket"></i> --}}
              <div>Toplu Fiyat Güncelleme</div>
            </a>
          </li>
        </ul>
      </li>

      <li class="menu-item">
        <a href="/dashboard" class="menu-link">
          <i class="menu-icon ti tabler-color-swatch"></i>
          <div>Kategori Yönetimi</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="/dashboard" class="menu-link">
          <i class="menu-icon ti tabler-folders"></i>
          <div>Menü Yönetimi</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="/dashboard" class="menu-link">
          <i class="menu-icon ti tabler-palette"></i>
          <div>Menü Tasarımı</div>
          {{-- <div class="badge text-bg-primary text-sm rounded-pill ms-auto">Tema</div> --}}
        </a>
      </li>

      <li class="menu-item">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
          <i class="menu-icon ti tabler-qrcode"></i>
          <div>QR Kod</div>
          {{-- <div class="badge text-bg-success text-sm rounded-pill ms-auto">İndir</div> --}}
        </a>
        <ul class="menu-sub">
          <li class="menu-item">
            <a href="app-academy-course.html" class="menu-link">
              <div>Masa QR</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="app-academy-course-details.html" class="menu-link">
              <div>Paket Sipariş QR</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              {{-- <i class="menu-icon fa-solid fa-rocket"></i> --}}
              <div>Garson QR</div>
            </a>
          </li>
        </ul>
      </li>

      <li class="menu-item">
        <a href="/" class="menu-link">
          <i class="menu-icon ti tabler-heart-discount"></i>
          <div>Kampanyalar</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
          <i class="menu-icon ti tabler-world-bolt"></i>
          <div>Çoklu Dil</div> 
        </a>
        <ul class="menu-sub">
          <li class="menu-item">
            <a href="app-academy-course.html" class="menu-link">
              <div>Ürün Çeviri</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="app-academy-course-details.html" class="menu-link">
              <div>Alt Ürün Çeviri</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              {{-- <i class="menu-icon fa-solid fa-rocket"></i> --}}
              <div>Menü Çeviri</div>
            </a>
          </li>
        </ul>
      </li>

      <li class="menu-item">
        <a href="/" class="menu-link">
          <i class="menu-icon ti tabler-bubble-text"></i> 
          <div>Müşteri Yorumları</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="/" class="menu-link">
          <i class="menu-icon ti tabler-credit-card-pay"></i> 
          <div>Abonelik Satın Al</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="/" class="menu-link">
          <i class="menu-icon ti tabler-affiliate"></i> 
          <div>Bayi İşlemleri</div>
        </a>
      </li>

      <li class="menu-item">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
          <i class="menu-icon ti tabler-cash-register"></i>
          <div>Sipariş İşlemleri</div> 
        </a>
        <ul class="menu-sub">
          <li class="menu-item">
            <a href="app-academy-course.html" class="menu-link">
              <div>Siparişler</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="app-academy-course-details.html" class="menu-link">
              <div>Masalar</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              <div>Gün Sonu</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              <div>Garson Yönetimi</div>
            </a>
          </li>
          <li class="menu-item">
            <a href="/" class="menu-link">
              <div>Yazıcı Uygulaması</div>
            </a>
          </li>
        </ul>
      </li>

      

    </ul>
  </aside>

  <div class="menu-mobile-toggler d-xl-none rounded-1">
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
      <i class="ti tabler-menu icon-base"></i>
      <i class="ti tabler-chevron-right icon-base"></i>
    </a>
  </div>
  <!-- / Menu -->