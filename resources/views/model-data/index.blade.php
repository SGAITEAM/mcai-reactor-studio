@extends('layouts.app')
@section('title', 'Model ve Veri | MCAI')
@section('content')
@php
    $labels = [
        'u235_enrichment_wt_percent' => ['U-235 zenginliği', 'ağ. %'],
        'fuel_temperature_K' => ['Yakıt sıcaklığı', 'K'],
        'moderator_temperature_K' => ['Moderatör sıcaklığı', 'K'],
        'coolant_pressure_MPa' => ['Soğutucu basıncı', 'MPa'],
        'elemental_boron_ppm' => ['Elementel bor', 'ppm'],
        'pin_pitch_cm' => ['Pin pitch', 'cm'],
        'pellet_radius_cm' => ['Yakıt pelet yarıçapı', 'cm'],
        'insertion_percent' => ['Kontrol çubuğu sokulması', '%'],
    ];
    $splitLabels = ['cv_oof' => '5 katlı CV / OOF', 'calibration' => 'Kalibrasyon', 'independent_test' => 'Bağımsız test'];
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div>
    <p class="fw-semibold text-primary mb-1">MCAI / ARAŞTIRMA KAYITLARI</p><h1 class="h3 mb-2">Model ve Veri</h1>
    <p class="text-body-secondary mb-0">OpenMC referansları, vekil model performansı ve bilimsel sınırlar.</p></div>
    @if($model)<span class="badge bg-label-primary px-3 py-2">v{{ $model['package_version'] }} · Keşifsel araştırma modeli</span>@endif
</header>
@if(!$model)
    <section class="card"><div class="card-body"><h2 class="h5">Araştırma kaydı kullanılamıyor</h2>
        <p class="mb-0 text-body-secondary">Model manifesti bulunamadı veya doğrulanamadı. Bilimsel metrikler gösterilmiyor.</p></div></section>
@else
<div class="alert alert-info" role="status">Bu sayfa yerel manifesti gösterir; canlı FastAPI durumu veya tekil tahmin güvenilirliği değildir. Teknik statü: <code>{{ $model['status'] }}</code>.</div>
<div class="row g-3 mb-4" aria-label="Temel araştırma özeti">
    <div class="col-md-6"><section class="card h-100"><div class="card-body"><small class="text-body-secondary">k<sub>eff</sub> · 5 katlı CV / OOF MAE</small>
        <div class="h3 my-2">{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</div><p class="small mb-0">{{ $model['selection']['keff']['model'] }} · OpenMC referanslarına karşı, 464 eğitim senaryosu.</p></div></section></div>
    <div class="col-md-6"><section class="card h-100"><div class="card-body"><small class="text-body-secondary">3B alan · 5 katlı CV / OOF bağıl L2</small>
        <div class="h3 my-2">%{{ number_format(100 * $model['selection']['field']['cv_relative_l2'], 2, ',', '') }}</div><p class="small mb-0">{{ $model['selection']['field']['model'] }} · normalize kappa-fission alanı.</p></div></section></div>
</div>
<div class="row g-3 mb-4"><div class="col-lg-7"><section class="card h-100"><div class="card-body"><h2 class="h5">Model kimliği ve veri envanteri</h2>
    <div class="row g-3 small"><div class="col-sm-6"><strong>Sürüm</strong><br>v{{ $model['package_version'] }}</div><div class="col-sm-6"><strong>Durum</strong><br>{{ $model['status'] }}</div>
    <div class="col-sm-6"><strong>Fiziksel girdiler</strong><br>{{ count($model['feature_order']) }} · manifest özellik sırası</div><div class="col-sm-6"><strong>Alan boyutu</strong><br>{{ implode(' × ', $model['field_shape_zyx']) }} · [z,y,x]</div>
    <div class="col-sm-6"><strong>Model seçimi</strong><br>{{ $model['selection']['selection_data'] }}</div><div class="col-sm-6"><strong>Bağımsız nihai test</strong><br>{{ empty($evaluation['splits']['independent_test']) ? 'Henüz tamamlanmadı' : count($evaluation['splits']['independent_test']).' eşleşmiş kayıt (ayrıntılar aşağıda)' }}</div></div>
    <p class="small text-body-secondary mt-3 mb-0">Paket açıklamasında 512 kayıtlı senaryo belirtilir; bu repoda tam senaryo envanteri bulunmaz. Önceden incelenmiş 23 kayıt bağımsız test olarak kullanılmamıştır.</p>
</div></section></div><div class="col-lg-5"><section class="card h-100"><div class="card-body"><h2 class="h5">Yöntem</h2>
    <p><strong>k<sub>eff</sub>:</strong> {{ $model['keff'] }}</p><p><strong>3B alan:</strong> {{ $model['field'] }}</p>
    <p class="small text-body-secondary mb-0">İki ayrı vekil model. Kaynak kimliği: <code>{{ $model['source'] }}</code>. Metrik kaydı: <code>model_manifest.json</code>.</p>
</div></section></div></div>

<details id="model-advanced" class="card mb-4"><summary class="card-header fw-semibold" style="cursor:pointer">Gelişmiş inceleme · veri ayrımları, kapsam ve kanıt grafikleri</summary><div class="card-body">
    <h2 class="h5">Değerlendirme ayrımları</h2><div class="table-responsive mb-4"><table class="table table-sm align-middle"><thead><tr><th>Veri ayrımı</th><th>k<sub>eff</sub> MAE</th><th>3B bağıl L2</th><th>Kaynak</th></tr></thead><tbody>
        <tr><th>5 katlı CV / OOF · 464 eğitim</th><td>{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</td><td>{{ number_format($model['selection']['field']['cv_relative_l2'], 6, ',', '') }}</td><td>Manifest · seçim kaydı</td></tr>
        <tr><th>Kalibrasyon · 25 senaryo</th><td>{{ number_format($model['selection']['keff']['calibration_mae'], 6, ',', '') }}</td><td>{{ number_format($model['selection']['field']['calibration_relative_l2'], 6, ',', '') }}</td><td>Manifest · kalibrasyon kaydı</td></tr>
        @if(empty($evaluation['splits']['independent_test']))<tr><th>Bağımsız nihai test</th><td colspan="2">Henüz tamamlanmadı</td><td>Sonuç kaydı yok</td></tr>
        @else<tr><th>Bağımsız nihai test · {{ count($evaluation['splits']['independent_test']) }} eşleşmiş kayıt</th><td>{{ number_format(array_sum(array_column($evaluation['splits']['independent_test'], 'absolute_error')) / count($evaluation['splits']['independent_test']), 6, ',', '') }} (kayıt ort.)</td><td>Alan toplu metriği raporlanmadı</td><td>İsteğe bağlı eşleşmiş araştırma kaydı</td></tr>@endif
    </tbody></table></div><p class="small text-body-secondary">Bu toplu metrikler tekil senaryo hatası değildir. Kalibrasyon ve çapraz doğrulama farklı veri ayrımlarıdır.</p>

    <h2 class="h5 mt-4">Sekiz girdi ve eğitim kapsamı</h2><p class="small text-body-secondary">Min–max yalnızca eşleşen eğitim girdisi satırları varsa hesaplanır. Laboratuvar slider sınırları doğrulanmış eğitim kapsamı sayılmaz.</p>
    <div class="table-responsive mb-4"><table class="table table-sm"><thead><tr><th>Sıra</th><th>Model girdisi</th><th>Birim</th><th>Eğitim min–max</th></tr></thead><tbody>
    @foreach($model['feature_order'] as $index => $feature)
        <tr><td>{{ $index + 1 }}</td><th>{{ $labels[$feature][0] ?? $feature }}<small class="d-block fw-normal text-body-secondary">{{ $feature }}</small></th><td>{{ $labels[$feature][1] ?? '—' }}</td>
        <td>@if(isset($evaluation['ranges'][$feature])){{ number_format($evaluation['ranges'][$feature][0], 4, ',', '') }} – {{ number_format($evaluation['ranges'][$feature][1], 4, ',', '') }}@else<span class="text-body-secondary">Eğitim satırları yok</span>@endif</td></tr>
    @endforeach
    </tbody></table></div><p class="small text-body-secondary">Min–max içinde olmak güvenilir tahmin veya fiziksel güvenlik anlamına gelmez; OOD ve belirsizlik hesaplanmıyor.</p>

    <h2 class="h5 mt-4">Senaryo bazlı kanıt grafikleri</h2>
    @if(empty($evaluation['splits']))
        <div class="rounded border p-3 text-body-secondary" role="status">Eşleşen OpenMC referansı ve model tahmini kayıtları bulunmuyor. Gerçek senaryo bazlı araştırma kaydı gelene kadar grafik ve PNG dışa aktarımı gösterilmez.</div>
    @else
        <label for="model-split" class="form-label">Değerlendirme ayrımı</label><select id="model-split" class="form-select mb-3" style="max-width:28rem">@foreach($evaluation['splits'] as $split => $records)<option value="{{ $split }}">{{ $splitLabels[$split] }} · {{ count($records) }} eşleşmiş kayıt</option>@endforeach</select>
        <div id="model-chart-status" class="small text-body-secondary mb-2" role="status"></div>
        <div class="row g-3">
        @foreach(['comparison' => 'OpenMC ve model k_eff', 'error' => 'Mutlak k_eff hatası', 'field' => 'Senaryo bazlı 3B bağıl L2', 'parameter' => 'Parametreye göre k_eff hatası'] as $chart => $title)
            <div class="col-12 col-xl-6"><section class="rounded border p-3 h-100"><h3 class="h6">{{ $title }}</h3>
            @if($chart === 'parameter')<label class="form-label" for="model-feature">Fiziksel girdi</label><select id="model-feature" class="form-select form-select-sm mb-2">@foreach($model['feature_order'] as $feature)<option value="{{ $feature }}">{{ $labels[$feature][0] ?? $feature }} ({{ $labels[$feature][1] ?? '—' }})</option>@endforeach</select>@endif
            <canvas data-model-chart="{{ $chart }}" class="w-100" height="260" aria-label="{{ $title }}"></canvas><button type="button" class="btn btn-sm btn-outline-primary mt-2" data-export="{{ $chart }}">PNG indir</button></section></div>
        @endforeach
        </div><button id="model-export-csv" type="button" class="btn btn-sm btn-outline-secondary mt-3">Eşleşen kayıtları CSV indir</button>
        <script type="application/json" id="model-evaluation-data">@json($evaluation['splits'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    @endif
    <p class="small text-body-secondary mt-3 mb-0">Grafik kanıtı: {{ $evaluation['source'] ?? 'Senaryo bazlı kayıt bekleniyor' }}. Özet metrikler yalnız manifestten, grafikler yalnız eşleşen kayıt dosyasından gelir.</p>
</div></details>
<section class="card"><div class="card-body"><h2 class="h5">Modelin Kapsamı ve Sınırlılıkları</h2><ul class="mb-0">
    <li>OpenMC Monte Carlo sonuçlarıyla geliştirilmiş tek bir 17×17 PWR yakıt demeti modeli; tüm reaktör çekirdeğini temsil etmez.</li>
    <li>k<sub>eff</sub> ve 20×17×17 normalize kappa-fission alanı ayrı vekil modellerden gelir. CV metriği tekil hata garantisi değildir.</li>
    <li>Ham 3B çıktı negatif voxel içerebilir; yeni senaryolarda doğrulanmış yakıt maskesi veya fiziksel kısıtlı son işleme uygulanmaz.</li>
    <li>Belirsizlik kalibrasyonu, parametrik geçerlilik ve bağımsız fiziksel kabul tamamlanmadı. ML tahminleri gerçek işletim veya nükleer güvenlik kararı için kullanılmaz.</li>
    <li>Laboratuvardaki parçacıklar eğitimsel efekttir; hesaplanmış akı veya Monte Carlo geçmişi değildir.</li>
</ul></div></section>
@endif
@endsection
@push('vendor-scripts')<script type="module" src="{{ asset('js/mcai-model-data.js') }}"></script>@endpush
