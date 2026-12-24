@extends('layouts.app')
@section('title', 'Model ve Veri | MCAI')
@section('content')
@php
    $r = $model['research_v2'];
    $labels = [
        'u235_enrichment_wt_percent' => ['U-235 zenginliği', 'ağ. %'],
        'fuel_temperature_K' => ['Yakıt sıcaklığı', 'K'],
        'moderator_temperature_K' => ['Moderatör sıcaklığı', 'K'],
        'coolant_pressure_MPa' => ['Soğutucu basıncı', 'MPa'],
        'elemental_boron_ppm' => ['Elementel bor', 'ppm'],
        'pin_pitch_cm' => ['Pin aralığı', 'cm'],
        'pellet_radius_cm' => ['Pelet yarıçapı', 'cm'],
        'insertion_percent' => ['Kontrol çubuğu girişi', '%'],
    ];
    $exampleLabels = ['low'=>'Düşük giriş','middle'=>'Orta giriş','high'=>'Yüksek giriş','largest_k_model_disagreement'=>'En büyük skaler model uyuşmazlığı'];
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><h1 class="h3 mb-1">Model ve Veri</h1><p class="text-body-secondary mb-0">MCAI v2 · Araştırma yöntemleri, model açıklamaları ve veri kapsamı</p></div>
    <span class="badge bg-label-primary px-3 py-2">v{{ $model['package_version'] }}</span>
</header>
<div class="alert alert-info">Kayıtlı araştırma verileri. Fiziksel kabul: değerlendirilmedi; tekil tahmin belirsizliği kalibre edilmedi.</div>
<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-0">Veri ayrımları ve performans</h2></div><div class="card-body">
    <p>1.024 benzersiz senaryo: 960 geliştirme, 64 ayrı birincil test. Beş katta 768 eğitim ve 192 doğrulama kaydı; ayrı kalibrasyon kümesi yok.</p>
    <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Veri ayrımı</th><th>k<sub>eff</sub> yöntemi</th><th>MAE</th><th>Ham alan bağıl L₂</th></tr></thead><tbody>
        <tr><th>960 OOF · keşifsel</th><td>%15/%85</td><td>{{ number_format($r['oof']['keff_mae'], 6, ',', '') }}</td><td>{{ number_format($r['oof']['field_relative_l2'], 6, ',', '') }}</td></tr>
        <tr><th>64 birincil test · sabit yöntem</th><td>%50/%50</td><td>{{ number_format($r['independent_primary']['new_keff_mae'], 6, ',', '') }}</td><td>{{ number_format($r['independent_primary']['new_field_relative_l2'], 6, ',', '') }}</td></tr>
        <tr><th>64 birincil test · dağıtım adayı</th><td>%15/%85</td><td>Yayımlanmadı</td><td>—</td></tr>
    </tbody></table></div>
    <p class="small text-body-secondary mb-0">Alan yöntemi PCA12 + CatBoost; skaler ağırlıklar 64 sonuç görüldükten sonra geliştirme OOF üzerinde seçildi. @if(!($evaluation['available'] ?? false))Senaryo bazlı eşleştirme dosyaları doğrulanamadığı için grafikler üretilmiyor.@endif</p>
</div></section>
@if($evaluation['available'] ?? false)
<details id="model-advanced" class="card mb-4" open>
    <summary class="card-header fw-semibold" style="cursor:pointer">Senaryo bazlı araştırma grafikleri</summary>
    <div class="card-body">
        <p class="text-body-secondary small">Gerçek OpenMC referansları ile eşleştirilmiş araştırma tahminleri. 960 OOF grafikleri %15/%85, 64 birincil test grafikleri sabit %50/%50 skaler modele aittir. 3B alan her iki ayrımda PCA12 + CatBoost'tur.</p>
        <label for="model-split" class="form-label">Değerlendirme ayrımı</label>
        <select id="model-split" class="form-select mb-3" style="max-width:32rem" data-split-labels="{{ json_encode($evaluation['split_labels']) }}">
            @foreach($evaluation['split_labels'] as $split => $label)<option value="{{ $split }}">{{ $label }}</option>@endforeach
        </select>
        <div id="model-chart-status" class="small text-body-secondary mb-3" role="status"></div>
        <div class="row g-3">
        @foreach(['comparison'=>'OpenMC ve model k_eff', 'error'=>'Mutlak k_eff hata dağılımı', 'field'=>'Ham 3B bağıl L₂ hata dağılımı', 'parameter'=>'Parametreye göre k_eff hatası'] as $chart => $title)
            <div class="col-12 col-xl-6"><section class="border rounded p-3 h-100">
                <h3 class="h6">{{ $title }}</h3>
                @if($chart === 'parameter')<label for="model-feature" class="form-label">Fiziksel girdi</label><select id="model-feature" class="form-select form-select-sm mb-2">@foreach($model['feature_order'] as $key)<option value="{{ $key }}">{{ $labels[$key][0] }} ({{ $labels[$key][1] }})</option>@endforeach</select>@endif
                <canvas data-model-chart="{{ $chart }}" class="w-100" height="300" aria-label="{{ $title }}"></canvas>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-export="{{ $chart }}">PNG indir</button>
            </section></div>
        @endforeach
        </div>
        <button id="model-export-csv" type="button" class="btn btn-sm btn-outline-secondary mt-3">Seçili eşleştirme kayıtlarını CSV indir</button>
        <h3 class="h5 mt-5">Aynı 64 test senaryosunda eski ve yeni model</h3>
        <p class="small text-body-secondary">Her nokta eşleşen bir senaryodur; yatay eksen 464 eğitimli eski model, düşey eksen 960 eğitimli yeni model hatası. Köşegenin altındaki noktalar yeni modelde daha düşük hata gösterir. Bu iki grafik seçili veri ayrımından bağımsız, sabit 64 test kaydını kullanır.</p>
        <div class="row g-3">
        @foreach(['paired_keff'=>'Eşleştirilmiş mutlak k_eff hatası · %50/%50','paired_field'=>'Eşleştirilmiş ham 3B bağıl L₂ · PCA12 + CatBoost'] as $chart=>$title)
            <div class="col-12 col-xl-6"><section class="border rounded p-3 h-100"><h4 class="h6">{{ $title }}</h4><canvas data-model-chart="{{ $chart }}" class="w-100" height="300" aria-label="{{ $title }}"></canvas><button type="button" class="btn btn-sm btn-outline-primary mt-2" data-export="{{ $chart }}">PNG indir</button></section></div>
        @endforeach
        </div>
        <p class="small text-body-secondary mt-3 mb-0">Kaynak: {{ $evaluation['source'] }} · 1.024 benzersiz kimlik, 960 OOF ve ayrı 64 test doğrulandı. %15/%85 için ayrı bağımsız test sonucu yayımlanmadı.</p>
        <script type="application/json" id="model-evaluation-data">@json($evaluation['splits'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    </div>
</details>
@endif
<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-1">Gözlenen geliştirme kapsamı</h2><p class="text-body-secondary mb-0">Manifestteki min–maks değerleri · 960 senaryo</p></div><div class="card-body">
    <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Fiziksel girdi</th><th>Birim</th><th>Min</th><th>Maks</th></tr></thead><tbody>
    @foreach($model['feature_order'] as $key)
        <tr><th>{{ $labels[$key][0] }}</th><td>{{ $labels[$key][1] }}</td><td>{{ $model['observed_development_min'][$key] }}</td><td>{{ $model['observed_development_max'][$key] }}</td></tr>
    @endforeach
    </tbody></table></div>
    <p class="small text-body-secondary mb-0">Tek değişken min–maks sınırları birlikte fiziksel geçerlilik veya işletme güvenliği garantisi değildir.</p>
</div></section>
<div class="row g-4 mb-4">
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Global SHAP · k<sub>eff</sub></h2><p class="text-body-secondary mb-0">%15 XGBoost + %85 CatBoost</p></div><div class="card-body">@include('research.shap-bars', ['rows' => $r['shap']['keff'], 'color'=>'primary'])</div></section></div>
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Global SHAP · ham 3B alan</h2><p class="text-body-secondary mb-0">PCA12 + CatBoost</p></div><div class="card-body">@include('research.shap-bars', ['rows' => $r['shap']['field'], 'color'=>'info'])</div></section></div>
</div>
<p class="small text-body-secondary">960 geliştirme kaydından ortalama mutlak katkı payları; 64 test kaydı SHAP analizine girmedi. Bunlar nedensellik, enerji payı veya hata olasılığı değildir.</p>
<details class="card mb-4"><summary class="card-header fw-semibold" style="cursor:pointer">Eksenel SHAP katkıları · 20 katman</summary><div class="card-body">
    <p class="small text-body-secondary">Her girdi için eksenel profil katkısının ortalama mutlak değeri. z=0 alt katman, z=19 üst katman; indisler fiziksel uzunluk değildir.</p>
    <div class="table-responsive"><table class="table table-sm text-nowrap"><thead><tr><th>Katman</th>@foreach($model['feature_order'] as $key)<th>{{ $labels[$key][0] }}</th>@endforeach</tr></thead><tbody>
        @for($z=0; $z<20; $z++)<tr><th>z={{ $z }}</th>@foreach($model['feature_order'] as $key)<td>{{ sprintf('%.3e', $r['shap']['axial'][$key][$z]) }}</td>@endforeach</tr>@endfor
    </tbody></table></div>
</div></details>
<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-1">Kayıtlı SHAP waterfall örnekleri</h2><p class="text-body-secondary mb-0">Dört geliştirme kaydı · Kullanıcının güncel tahminine ait değildir</p></div><div class="card-body">
    <div class="row g-3">
    @foreach($r['shap']['examples'] as $example)
        <div class="col-lg-6"><figure class="border rounded p-3 mb-0 h-100">
            <figcaption class="mb-2"><strong>{{ $exampleLabels[$example['rule']] }}</strong><div class="small text-body-secondary">Giriş: %{{ number_format($example['insertion_percent'],2,',','') }} · SHAP toplamı: {{ number_format($example['prediction'],6,',','') }}</div></figcaption>
            <img src="{{ route('model-data.shap', $example['rule']) }}" class="img-fluid w-100 bg-white rounded" alt="{{ $exampleLabels[$example['rule']] }} için kayıtlı SHAP katkı grafiği" loading="lazy">
        </figure></div>
    @endforeach
    </div>
    <p class="small text-body-secondary mt-3 mb-0">Canlı senaryo için SHAP çalıştırılmıyor. Skaler ensemble toplamsallık kontrolünde en büyük fark {{ sprintf('%.2e',$r['shap']['max_keff_residual']) }}.</p>
</div></section>
<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-0">Sınırlılıklar ve göreli öncelik göstergeleri</h2></div><div class="card-body">
    <ul class="mb-0">
        <li>S6: ham alan modellerinin uyuşmazlık sırası; S9: skaler ve alan uyuşmazlığı ile komşu uzaklığı sıralarının ortalaması. Kalibre edilmemiştir; hata olasılığı değildir.</li>
        <li>Laboratuvar, kapsam dışı girdilerde yeniden değerlendirme; S6 veya S9 ≥ 0,80 olduğunda ek Monte Carlo doğrulaması önerir. Bu keşifsel arayüz işareti canlı modelde doğrulanmış eşik veya sabit hesaplama bütçesi değildir. Eşik altında olmak ek doğrulama gereksinimini dışlamaz.</li>
        <li>Ham alan negatif voxel içerebilir ve toplamı tam 1 olmayabilir. Yeni senaryolarda doğrulanmış yakıt maskesi uygulanmaz.</li>
        <li>Tek 17×17 demet kapsamı; tüm reaktör çekirdeği, gerçek işletim veya nükleer güvenlik kararı kapsamında değildir.</li>
        <li>Otomatik OpenMC koşusu, yeniden eğitim ve senaryoya özel SHAP hesaplaması bu uygulamada başlatılmaz.</li>
    </ul>
</div></section>
<p class="small text-body-secondary mb-0">Model: <code>{{ $model['model_version'] }}</code> · Kaynak: {{ $r['source'] }}. Metrik ve grafik kayıtları model paketinin dışında tutulur.</p>
@endsection
@push('vendor-scripts')<script type="module" src="{{ asset('js/mcai-model-data.js') }}"></script>@endpush
