@extends('layouts.app')

@section('title', 'Genel Bakış | MCAI')

@section('content')
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <p class="fw-semibold text-primary mb-1">MCAI / ARAŞTIRMA ÖZETİ</p>
        <h1 class="h3 mb-2">Monte Carlo ve vekil model araştırması</h1>
        <p class="text-body-secondary mb-0">17×17 reaktör demeti · OpenMC V2 deney kümesi</p>
    </div>
    <span class="badge bg-label-warning px-3 py-2">Keşif aşaması · bilimsel kabul bekliyor</span>
</header>

<div class="alert alert-info d-flex gap-3 mb-4" role="status">
    <i class="icon-base ti tabler-plug-off icon-md flex-shrink-0" aria-hidden="true"></i>
    <div><strong>Canlı API bağlantısı yok.</strong> Bu ekran kayıtlı araştırma raporlarının sabit özetidir. Yeni deneyler ve model sonuçları otomatik güncellenmez.</div>
</div>

<div class="row g-4 mb-4">
    @foreach([
        ['OpenMC deneyleri', '512', 'Benzersiz senaryo · tamamlanmış transport kaydı', 'tabler-atom', 'primary'],
        ['Fiziksel girdiler', '8', 'Pilot parametre uzayında değişen girdi', 'tabler-adjustments-horizontal', 'info'],
        ['3B hedef alanı', '20 × 17 × 17', '[z, y, x] · normalize kappa-fission', 'tabler-cube', 'success'],
    ] as [$heading, $value, $description, $icon, $color])
    <div class="col-12 col-md-4">
        <section class="card h-100 border-top border-{{ $color }} border-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h6 text-body-secondary mb-0">{{ $heading }}</h2>
                    <i class="icon-base ti {{ $icon }} icon-md text-{{ $color }}" aria-hidden="true"></i>
                </div>
                <div class="h2 fw-bold text-heading mb-2">{{ $value }}</div>
                <p class="small mb-0">{{ $description }}</p>
            </div>
        </section>
    </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="card h-100">
            <div class="card-header pb-2">
                <h2 class="h5 mb-1">Araştırma iş akışı</h2>
                <p class="text-body-secondary mb-0">Kayıtlı kanıt ve açık değerlendirme adımları</p>
            </div>
            <div class="card-body">
                @foreach([
                    ['Deney verisi kaydedildi', '512 senaryo kimliği ve veri bütünlüğü raporda doğrulandı. k-effective geçmişi ile ham fission, kappa-fission ve flux tally kayıtları mevcut.', 'tabler-check', 'primary'],
                    ['Fiziksel doğrulama açık', 'Kaynak yakınsaması ve eğitim kabulü 512 senaryonun tamamında değerlendirilmedi. 264 senaryonun eşleşen statepoint dosyası erişilen arşivde eksik.', 'tabler-activity-heartbeat', 'warning'],
                    ['Bağımsız model testi hazırlanıyor', 'k-effective ve 3B alan modelleri donduruldu. Yeni bağımsız test için hazırlık raporu mevcut; sonuç henüz yok.', 'tabler-chart-dots-3', 'info'],
                ] as [$heading, $description, $icon, $color])
                <div class="d-flex gap-3 py-3 border-bottom">
                    <span class="badge bg-label-{{ $color }} p-2 align-self-start"><i class="icon-base ti {{ $icon }} icon-md" aria-hidden="true"></i></span>
                    <div><h3 class="h6 mb-1">{{ $heading }}</h3><p class="text-body-secondary mb-0">{{ $description }}</p></div>
                </div>
                @endforeach
            </div>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="card h-100">
            <div class="card-header pb-2"><h2 class="h5 mb-1">Model durumu</h2><p class="text-body-secondary mb-0">Bağımsız test hazırlığında sabitlenen adaylar</p></div>
            <div class="card-body">
                <div class="pb-3 border-bottom">
                    <span class="badge bg-label-primary mb-2">k<sub>eff</sub></span>
                    <h3 class="h6 mb-1">Halton 336 · XGBoost</h3>
                    <p class="small text-body-secondary mb-0">208 başlangıç + 128 Halton eğitim senaryosu</p>
                </div>
                <div class="py-3 border-bottom">
                    <span class="badge bg-label-info mb-2">3B alan</span>
                    <h3 class="h6 mb-1">Birleşik 464 · PCA12 + XGBoost</h3>
                    <p class="small text-body-secondary mb-0">208 başlangıç + 128 Halton + 128 adaptif eğitim senaryosu</p>
                </div>
                <p class="small text-body-secondary mb-0 pt-3">Modeller keşif aşamasındadır. Bağımsız test ve fiziksel kabul sonuçları bekleniyor.</p>
            </div>
        </section>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <section class="card h-100">
            <div class="card-header pb-2"><h2 class="h5 mb-1">Bilimsel çıktılar</h2><p class="text-body-secondary mb-0">Model ve sürümle eşleşen ölçümler</p></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">k<sub>eff</sub> · OOF MAE</span><div class="h5 my-2">Rapor bekleniyor</div><p class="small mb-0">Halton 336 modelinin değeri doğrulanamadı.</p></div></div>
                    <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">3B alan · bağıl L2</span><div class="h5 my-2">Rapor bekleniyor</div><p class="small mb-0">Birleşik 464 modelinin değeri doğrulanamadı.</p></div></div>
                </div>
                <p class="small text-body-secondary mt-3 mb-0">Alan, yakıt voxelleri üzerinde normalize fisyon enerjisi üretimi yaklaşımıdır. Mutlak güç değeri değildir.</p>
            </div>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="card h-100">
            <div class="card-header pb-2"><h2 class="h5 mb-1">Sekiz girdi</h2><p class="text-body-secondary mb-0">Raporlanan model özellikleri</p></div>
            <div class="card-body">
                <div class="row g-3 small">
                    <div class="col-6">U-235 zenginliği</div><div class="col-6">Yakıt sıcaklığı</div>
                    <div class="col-6">Moderatör sıcaklığı</div><div class="col-6">Soğutucu basıncı</div>
                    <div class="col-6">Elementel bor</div><div class="col-6">Pin aralığı</div>
                    <div class="col-6">Pelet yarıçapı</div><div class="col-6">Çubuk giriş oranı</div>
                </div>
            </div>
        </section>
    </div>
</div>

<p class="small text-body-secondary mt-4 mb-0">Kaynak: 512 senaryo fiziksel kabul takibi v1, bağımsız test ve model dondurma v1, 3B alan eğitim raporu. Görüntülenen özet sabittir.</p>
@endsection
