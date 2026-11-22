@extends('layouts.app')

@section('title', 'Model ve Veri | MCAI')

@section('content')
<header class="mb-4">
    <p class="fw-semibold text-primary mb-1">MCAI / ARAŞTIRMA MODELİ</p>
    <h1 class="h3 mb-2">Model ve Veri</h1>
    <p class="text-body-secondary">OpenMC Monte Carlo sonuçlarıyla eğitilmiş vekil modellerin yöntemi, ölçülen performansı ve kullanım sınırları.</p>
    <span class="badge bg-label-primary">v{{ $model['package_version'] }} · Keşifsel araştırma modeli ({{ $model['status'] }})</span>
</header>
<div class="row g-4 mb-4">
    <div class="col-md-6"><section class="card h-100"><div class="card-body"><h2 class="h5">k-effective</h2><div class="h3">{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</div><p class="mb-1">OOF MAE · 5 katlı çapraz doğrulama</p><p class="small text-body-secondary mb-0">%50 XGBoost + %50 CatBoost; OpenMC referans sonuçlarına karşı.</p></div></section></div>
    <div class="col-md-6"><section class="card h-100"><div class="card-body"><h2 class="h5">3B normalize kappa-fission</h2><div class="h3">{{ number_format($model['selection']['field']['cv_relative_l2'], 6, ',', '') }}</div><p class="mb-1">OOF bağıl L2 · yaklaşık %{{ number_format(100 * $model['selection']['field']['cv_relative_l2'], 2, ',', '') }}</p><p class="small text-body-secondary mb-0">PCA12 + CatBoost; ham 20 × 17 × 17 [z,y,x] çıktısı.</p></div></section></div>
</div>
<section class="card mb-4"><div class="card-body"><h2 class="h5">Veri ve yöntem</h2><p>Model paketi, tek 17 × 17 yakıt demeti için OpenMC simülasyon sonuçlarına dayanır. Manifestte model seçimi için 464 eğitim senaryosu, 5 katlı çapraz doğrulama ve ayrıca 25 kalibrasyon senaryosu kayıtlıdır. Bu metrikler tüm 512 kayıtlı senaryonun bağımsız testi anlamına gelmez.</p><p class="mb-0 small text-body-secondary">Kaynak: <code>services/inference-package/model_manifest.json</code> · {{ $model['source'] }}. Bu sayfa kayıtlı manifesti gösterir; canlı API sağlık durumu değildir.</p></div></section>
<section class="card"><div class="card-body"><h2 class="h5">Modelin Kapsamı ve Sınırlılıkları</h2>
    <ul class="mb-0">
        <li>Bu uygulama tek 17×17 yakıt demetini inceler; bütün reaktör çekirdeğini modellediği iddia edilmez. Enerji Dönüşümü'ndeki eğitimsel reaktivite tepkisi tam BEAVRS çekirdeğinin güç tepkisi değildir.</li>
        <li>Nötronik Etki gösterimindeki duyarlılık katsayısı kullanıcı varsayımıdır; OpenMC güç hesabına veya zaman bağımlı nokta kinetiği çözümüne dayanmaz. 0–2 güç çarpanı görsel sınırdır, güvenlik sınırı değildir.</li>
        <li>k-effective ve normalize kappa-fission alanı ayrı vekil modellerden gelir. Çapraz doğrulama metrikleri bir senaryo için kesin hata garantisi, güven skoru veya deneysel reaktör hata oranı değildir.</li>
        <li>Ham 3B tahmin negatif voxel içerebilir. Fiziksel kısıtlı son işleme ve yeni senaryolar için doğrulanmış yakıt maskesi uygulanmaz.</li>
        <li>Belirsizlik kalibrasyonu ve eğitim verisine yakınlık değerlendirmesi tamamlanmamıştır. Bağımsız fiziksel kabul değerlendirmesi yapılmamıştır.</li>
        <li>Hareketli parçacıklar eğitim amaçlı temsili efektlerdir; hesaplanmış nötron akısı veya Monte Carlo parçacık geçmişi değildir.</li>
        <li>Bu araştırma aracı gerçek reaktör işletimi veya güvenlik kararları için kullanılmaz.</li>
    </ul>
</div></section>
@endsection
