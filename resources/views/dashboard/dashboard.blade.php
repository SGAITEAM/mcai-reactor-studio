@extends('layouts.app')

@section('title', 'Genel Bakış | MCAI')

@section('content')
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <p class="fw-semibold text-primary mb-1">MCAI / ARAŞTIRMA ÖZETİ</p>
        <h1 class="h3 mb-2">Monte Carlo ve vekil model araştırması</h1>
        <p class="text-body-secondary mb-0">17×17 reaktör demeti · OpenMC V2 deney kümesi</p>
    </div>
    <span class="badge bg-label-primary px-3 py-2">Keşifsel araştırma modeli · v{{ $model['package_version'] }}</span>
</header>

<div class="alert alert-info d-flex gap-3 mb-4" role="status">
    <i class="icon-base ti tabler-plug-off icon-md flex-shrink-0" aria-hidden="true"></i>
    <div><strong>Bu özet manifestten okunur; canlı servis durumu değildir.</strong> Tahmin servisine Simülasyon Laboratuvarı üzerinden istek gönderilir. Buradaki çapraz doğrulama sonuçları tekil tahmin belirsizliği değildir.</div>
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
            <div class="card-header pb-2"><h2 class="h5 mb-1">Model durumu</h2><p class="text-body-secondary mb-0">Inference paketi v{{ $model['package_version'] }} · {{ $model['status'] }}</p></div>
            <div class="card-body">
                <div class="pb-3 border-bottom">
                    <span class="badge bg-label-primary mb-2">k<sub>eff</sub></span>
                    <h3 class="h6 mb-1">%50 XGBoost + %50 CatBoost</h3>
                    <p class="small text-body-secondary mb-0">OpenMC referanslarına karşı 5 katlı çapraz doğrulama</p>
                </div>
                <div class="py-3 border-bottom">
                    <span class="badge bg-label-info mb-2">3B alan</span>
                    <h3 class="h6 mb-1">PCA12 + CatBoost</h3>
                    <p class="small text-body-secondary mb-0">20 × 17 × 17 normalize kappa-fission ham çıktısı</p>
                </div>
                <p class="small text-body-secondary mb-0 pt-3">464 eğitim senaryosuyla 5 katlı CV; ayrıca 25 kalibrasyon senaryosu. Bağımsız fiziksel kabul değerlendirmesi yoktur.</p>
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
                    <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">k<sub>eff</sub> · OOF MAE</span><div class="h5 my-2">{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</div><p class="small mb-0">%50 XGBoost + %50 CatBoost · 5 katlı CV</p></div></div>
                    <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">3B alan · OOF bağıl L2</span><div class="h5 my-2">{{ number_format($model['selection']['field']['cv_relative_l2'], 6, ',', '') }}</div><p class="small mb-0">PCA12 + CatBoost · yaklaşık %{{ number_format(100 * $model['selection']['field']['cv_relative_l2'], 2, ',', '') }}</p></div></div>
                </div>
                <p class="small text-body-secondary mt-3 mb-0">OpenMC sonuçlarına karşı çapraz doğrulama; gerçek reaktöre karşı deneysel hata veya tekil tahmin garantisi değildir. <a href="{{ route('model-data') }}">Kapsam ve sınırlılıklar</a></p>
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

<p class="small text-body-secondary mt-4 mb-0">Performans kaynağı: inference-package/model_manifest.json · {{ $model['source'] }}. 512 kayıtlı senaryo bilgisi araştırma özetidir; performans metrikleri 464 eğitim senaryosunun çapraz doğrulamasındandır.</p>
@endsection
