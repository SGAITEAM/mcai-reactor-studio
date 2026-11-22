@extends('layouts.app')

@section('title', 'Simülasyon Laboratuvarı | MCAI')

@section('content')
<div id="simulation-lab" data-source="synthetic-demo" data-predict-url="{{ route('simulation-lab.predict') }}">
    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="fw-semibold text-primary mb-1">MCAI / ÇALIŞMA ALANI</p>
            <h1 class="h3 mb-2">Simülasyon Laboratuvarı</h1>
            <p class="text-body-secondary mb-0">Parametre yapılandırması, demet geometrisi ve normalize kappa-fission alanı</p>
        </div>
        <span class="badge bg-label-primary px-3 py-2">Araştırma modeli</span>
    </header>

    <p class="text-body-secondary small mb-3">Başlangıç görünümü sentetik DEMO'dur. Tahmin Et ile OpenMC sonuçları üzerinde eğitilmiş vekil modelin ham çıktısı alınır; geometri, kappa-fission alanı ve temsili parçacıklar ayrı katmanlardır.</p>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-xxl-3">
            <section class="card lab-parameter-card">
                <div class="card-header"><h2 class="h5 mb-1">Model girdileri</h2><p class="text-body-secondary mb-0">Slider sınırları arayüz içindir; doğrulanmış model eğitim aralığı değildir.</p></div>
                <div class="card-body lab-parameter-body">
                    <details class="lab-rod-control lab-parameter-group border rounded mb-2" open><summary class="fw-semibold px-3 py-2">Kontrol çubukları</summary><div class="px-3 pb-2"><div class="small text-body-secondary">Geometri animasyonu ve kullanici istegiyle model girdisi</div>
                        <div class="mt-2"><label class="form-label fw-semibold" for="lab-insertion">Kontrol çubuğu sokulması <output id="lab-insertion-value" for="lab-insertion">0%</output></label><input class="form-range" type="range" id="lab-insertion" min="0" max="100" step="1" value="0" title="%0 tamamen çekilmiş, %100 tamamen sokulmuş"><div class="d-flex justify-content-between text-body-secondary"><span>%0 · tamamen çekilmiş</span><span>%100 · tamamen sokulmuş</span></div></div>
                    </div></details>
                    <form id="lab-form" novalidate>
                        <div id="lab-parameters"></div>
                        <p class="small text-body-secondary">Pelet capi APIye yaricap olarak gonderilir. Basinç icin dogrulanmis slider araligi yoktur. Slider hareketi tahmin baslatmaz.</p>
                        <button class="btn btn-primary w-100" type="submit">Tahmin Et</button>
                        <div id="lab-form-status" class="small mt-3" role="status" aria-live="polite"></div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-xxl-9">
            <section class="card mb-4 lab-scene-card" id="lab-studio">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div><h2 class="h5 mb-1">Reactor Studio</h2><p id="lab-view-description" class="text-body-secondary mb-0">17×17 BEAVRS referans yerleşimi · 264 yakıt, 24 kılavuz, 1 enstrümantasyon</p></div>
                    <div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" id="lab-reset-view" type="button">Kamerayı sıfırla</button><button class="btn btn-sm btn-outline-primary" id="lab-fullscreen" type="button" aria-pressed="false">Tam ekran</button></div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3"><label class="form-label mb-0" for="lab-field-source">Alan veri kaynağı</label><select id="lab-field-source" class="form-select form-select-sm w-auto"><option value="demo">Sentetik DEMO</option><option value="raw" disabled>GERÇEK MODEL HAM TAHMİNİ (tahmin bekleniyor)</option></select></div>
                    <div id="lab-raw-field-warning" class="small text-primary mb-2" hidden>Araştırma modeli — ham çıktı. <a href="{{ route('model-data') }}">Kapsam ve sınırlılıklar</a></div>
                    <div class="btn-group mb-3" role="group" aria-label="3B görünüm modu">
                        <input type="radio" class="btn-check" name="lab-view" id="lab-view-geometry" value="geometry" checked><label class="btn btn-outline-primary" for="lab-view-geometry">Reaktör geometrisi</label>
                        <input type="radio" class="btn-check" name="lab-view" id="lab-view-energy" value="energy"><label class="btn btn-outline-primary" for="lab-view-energy">Enerji dağılımı · DEMO</label>
                    </div>
                    <div id="lab-volume" class="lab-volume rounded border" aria-label="Etkileşimli 3B alan"><canvas id="lab-volume-canvas"></canvas><div id="lab-three-geometry" class="lab-three-geometry" hidden></div><span class="lab-scene-badge badge bg-label-warning">Temsili animasyon</span><div class="lab-axis-legend" aria-hidden="true">X → &nbsp; Y ↗ &nbsp; Z ↑</div></div>
                    <div id="lab-geometry-legend" class="lab-geometry-legend small mt-2" aria-label="Geometri renkleri">
                        <label class="form-check me-3" title="Ham alan değiştirilmez. Renk bantları temsili geometride yakıt konumlarına yerleştirilir; gerçek geometri maskesi doğrulanmadı."><input class="form-check-input" type="checkbox" id="lab-show-fuel-field" checked> Ham ML alanını yakıt üzerinde göster</label>
                        <span><i class="lab-swatch lab-swatch-cladding"></i> Kaplama</span>
                        <span><i class="lab-swatch lab-swatch-pellet"></i> Pelet</span>
                        <span><i class="lab-swatch lab-swatch-guide"></i> Kılavuz</span>
                        <span><i class="lab-swatch lab-swatch-control"></i> Absorban</span>
                        <span><i class="lab-swatch lab-swatch-instrument"></i> Enstrümantasyon</span>
                    </div>
                    <div class="lab-studio-controls" aria-label="Sahne kontrolleri">
                        <details class="lab-control-drawer"><summary class="fw-semibold">Geometri ve animasyon kontrolleri</summary>
                    <div id="lab-geometry-controls" class="mb-3 small">
                        <div class="alert alert-warning py-2 mb-3">Kontrol çubuğu hareketi — yalnızca geometrik gösterim. 24 absorban çubuk birlikte hareket eder; fiziksel sonuçlar değişmez. Yerel OpenMC dosyasıyla koordinat eşleşmesi henüz doğrulanmadı.</div>
                        <div id="lab-geometry-renderer-status" class="text-body-secondary mb-2" role="status">3B geometri yükleniyor…</div>
                        <span class="me-3"><span class="badge bg-label-secondary">■</span> BEAVRS 2.0.2 Şekil 14</span>
                        <span class="me-3"><span class="badge bg-label-warning">■</span> Yakıt</span>
                        <span class="me-3"><span class="badge bg-label-info">■</span> Kılavuz</span>
                        <span class="me-3"><span class="badge bg-label-primary">●</span> 24 absorban</span>
                        <span><span class="badge bg-label-secondary">●</span> Merkez enstrümantasyon</span>
                        <div class="d-flex flex-wrap gap-3 mt-3 small" aria-label="Geometri katmanları">
                            <label class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-cladding" checked> Kaplama</label>
                            <label class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-pellet" checked> Pelet</label>
                            <label class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-guides" checked> Kılavuz</label>
                            <label class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-rods" checked> Kontrol çubuğu</label>
                            <label class="form-check"><input class="form-check-input" type="checkbox" id="lab-cladding-translucent"> Kaplama yarı saydam</label>
                        </div>
                        <p class="small text-body-secondary mb-1" title="Kaplama kalınlığı ve pelet-kaplama aralığı yerel OpenMC geometri dosyasıyla doğrulanmadı.">Pelet/kaplama kesiti ve aralığı temsili · gerçek OpenMC ölçüsü doğrulanmadı.</p>
                        <div class="lab-particle-controls rounded border p-2 mt-3">
                            <p class="fw-semibold mb-1">Temsili nötron hareketi — Monte Carlo parçacık geçmişi veya hesaplanmış nötron akısı değildir.</p>
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <div class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-particles" checked><label class="form-check-label" for="lab-show-particles">Parçacıkları göster</label></div><div class="form-check"><input class="form-check-input" type="checkbox" id="lab-show-fission" checked><label class="form-check-label" for="lab-show-fission">Temsili fisyon efekti</label></div>
                                <button class="btn btn-sm btn-outline-secondary" type="button" id="lab-particles-pause" aria-pressed="false">Animasyonu durdur</button>
                            </div>
                            <div class="row g-2 mt-1">
                                <div class="col-12 col-sm-6"><label class="form-label mb-1" for="lab-particle-speed">Görsel hız <output id="lab-particle-speed-value">2,25×</output></label><input class="form-range" type="range" id="lab-particle-speed" min="0.25" max="3" step="0.25" value="2.25"></div>
                                <div class="col-12 col-sm-6"><label class="form-label mb-1" for="lab-particle-density">Görsel parçacık yoğunluğu</label><select class="form-select form-select-sm" id="lab-particle-density"><option value="0.35">Düşük</option><option value="0.9" selected>Orta</option><option value="1">Yüksek</option></select></div>
                            </div>
                            <p class="small text-body-secondary mb-0">Eğitim amaçlı temsili animasyon. İki nötron çıkışı görsel sadeleştirmedir; hareket ve fisyon olayları hesaplanmış Monte Carlo sonuçları veya gerçek flux değildir.</p>
                        </div>
                    </div>
                        </details>
                        <div class="lab-energy-drawer" hidden>                    <div id="lab-energy-controls" hidden>
                    <div class="row g-3 mb-3 align-items-start">
                        <div class="col-12 col-md-5"><label class="form-label" for="lab-layer">Görünür katman <span id="lab-layer-label">Tümü</span></label><input class="form-range" type="range" id="lab-layer" min="0" max="20" value="20"><div class="small text-body-secondary">0–19 tek z katmanı, 20 tüm katmanlar</div></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="lab-threshold">Görünürlük eşiği <span id="lab-threshold-label">0%</span></label><input class="form-range" type="range" id="lab-threshold" min="0" max="90" step="5" value="0"></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="lab-voxels">Voxel görünümü</label><select id="lab-voxels" class="form-select"><option value="all">Tüm voxeller</option><option value="surface">Dış yüzey</option></select></div>
                    </div>
                    </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-3 small text-body-secondary"><span>Sol sürükle: döndür · Sağ sürükle: kaydır · Tekerlek: yakınlaştır · Tıkla: konum seç</span><span id="lab-selected-3d" aria-live="polite">Konum seçilmedi</span></div>
                    <div id="lab-energy-scale" hidden><div id="lab-color-scale" class="lab-color-scale mt-3" aria-hidden="true"></div><div class="d-flex justify-content-between small text-body-secondary"><span id="lab-scale-min">0</span><span id="lab-scale-zero">DEMO göreli renk</span><span id="lab-scale-max">1</span></div><p id="lab-scale-caption" class="small text-body-secondary mb-0">Sentetik DEMO normalize kappa-fission. Nötron akısı değildir.</p></div>
                </div>
            </section>

            <section class="card mb-4 lab-results-card">
                <div class="card-header"><h2 class="h5 mb-0">Tahmin ve hesaplama durumu</h2></div>
                <div class="card-body">
                    <p class="small text-body-secondary">OpenMC referanslarıyla değerlendirilmiş vekil modelin sonuçları.</p>
                    <div id="lab-raw-field-summary" class="small text-body-secondary mb-3" role="status">Ham 20×17×17 alan: tahmin bekleniyor. Görselleştirmede demo verisi kullanılıyor.</div>
                    <button id="lab-download-raw-field" type="button" class="btn btn-sm btn-outline-secondary mb-3" hidden>Ham alan JSON indir</button>
                    <div class="row g-3" id="lab-results">
                        @foreach(['keff' => 'k-effective tahmini', 'version' => 'Model sürümü', 'method' => 'Hesaplama yöntemi'] as $key => $label)
                        <div class="col-12 col-sm-6 col-lg-4"><div class="rounded border p-3 h-100"><div class="small text-body-secondary mb-2">{{ $label }}</div><strong data-result="{{ $key }}">Veri bekleniyor</strong></div></div>
                        @endforeach
                    </div>
                    <p class="small text-body-secondary mt-3 mb-0">5 katlı CV · k<sub>eff</sub> OOF MAE <strong>{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</strong> · 3B alan OOF bağıl L2 <strong>{{ number_format($model['selection']['field']['cv_relative_l2'], 6, ',', '') }}</strong>. Bunlar tekil tahmin belirsizliği değildir.</p>
                    <details class="small mt-3"><summary class="fw-semibold">Modelin Kapsamı ve Sınırlılıkları</summary><p class="mt-2 mb-1">Belirsizlik kalibrasyonu, eğitim kapsamına yakınlık değerlendirmesi ve adaptif Monte Carlo yönlendirmesi henüz uygulanmıyor. Ham alan negatif voxel içerebilir; fiziksel kısıtlı son işleme ve yeni senaryolar için doğrulanmış yakıt maskesi yoktur.</p><p class="mb-0">Tek 17×17 demet için araştırma aracıdır; gerçek reaktör işletimi ve güvenlik kararları için kullanılmaz. <a href="{{ route('model-data') }}">Yöntem ve tüm bilimsel sınırlılıklar</a></p></details>
                </div>
            </section>

            <div class="row g-4">
                <div class="col-12 col-xxl-7">
                    <section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">2B kesitler</h2><p class="text-body-secondary mb-0">Aynı sentetik 3B veri dizisinden oluşturulur</p></div>
                        <div class="card-body">
                            <div class="row g-3 align-items-end mb-3"><div class="col-6"><label class="form-label" for="lab-plane">Düzlem</label><select id="lab-plane" class="form-select"><option value="xy">XY · z sabit</option><option value="xz">XZ · y sabit</option><option value="yz">YZ · x sabit</option></select></div><div class="col-6"><label class="form-label" for="lab-slice">Kesit indeksi</label><input id="lab-slice" class="form-range" type="range" min="0" max="19" value="10"><span id="lab-slice-label" class="small">z = 10</span></div></div>
                            <p id="lab-slice-source" class="small text-body-secondary">Veri kaynağı: sentetik DEMO.</p><canvas id="lab-slice-canvas" class="lab-slice" aria-label="2B kesit"></canvas>
                            <p id="lab-selected-2d" class="small text-body-secondary mb-0 mt-2" aria-live="polite">Bir hücre seçin.</p>
                        </div>
                    </section>
                </div>
                <div class="col-12 col-xxl-5">
                    <section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Model açıklaması</h2><p class="text-body-secondary mb-0">SHAP parametre etkileri</p></div><div class="card-body d-flex align-items-center"><div class="text-body-secondary"><i class="icon-base ti tabler-chart-bar icon-md mb-2" aria-hidden="true"></i><p class="mb-1 fw-semibold">Model açıklaması bekleniyor</p><p class="small mb-0">SHAP verileri henüz sağlanmıyor; bu panel gerçek açıklama bekliyor.</p></div></div></section>
                </div>
            </div>
            <section class="card mt-4"><div class="card-header"><h2 class="h5 mb-0">Senaryo karşılaştırması</h2></div><div class="card-body text-body-secondary">Karşılaştırılacak kayıtlı senaryo verisi bekleniyor.</div></section>
        </div>
    </div>
</div>
@endsection

@push('vendor-styles')
<link rel="stylesheet" href="{{ asset('css/mcai-lab.css') }}">
@endpush
@push('vendor-scripts')
<script type="importmap">{"imports":{"three":"https://cdn.jsdelivr.net/npm/three@0.181.2/build/three.module.js","three/addons/":"https://cdn.jsdelivr.net/npm/three@0.181.2/examples/jsm/"}}</script>
<script type="module" src="{{ asset('js/mcai-lab/index.js') }}"></script>
@endpush
