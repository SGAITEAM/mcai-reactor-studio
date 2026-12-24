@extends('layouts.app')

@section('title', 'Simülasyon Laboratuvarı | MCAI')

@section('content')
@php($v2 = $model['research_v2'] ?? null)
<div id="simulation-lab" data-source="synthetic-demo" data-predict-url="{{ route('simulation-lab.predict') }}" data-research-bounds="{{ $v2 ? json_encode($model['pilot_bounds']) : '' }}">
    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="fw-semibold text-primary mb-1">MCAI / ÇALIŞMA ALANI</p>
            <h1 class="h3 mb-2">Simülasyon Laboratuvarı</h1>
            <p class="text-body-secondary mb-0">Parametre yapılandırması, demet geometrisi ve normalize kappa-fission alanı</p>
        </div>
        <span class="badge bg-label-primary px-3 py-2">Araştırma modeli</span>
    </header>

    <p class="text-body-secondary small mb-3">Başlangıç görünümü sentetik DEMO'dur. Tahmin Et ile OpenMC sonuçları üzerinde eğitilmiş vekil modelin ham çıktısı alınır; geometri, kappa-fission alanı ve temsili parçacıklar ayrı katmanlardır.</p>

    <div class="lab-workspace">
        <div class="lab-parameters-column">
            <section class="card lab-parameter-card">
                <div class="card-header"><h2 class="h5 mb-1">Model girdileri</h2><p class="text-body-secondary mb-0">{{ $v2 ? 'Slider sınırları, gözlenen geliştirme kapsamıdır; fiziksel geçerlilik garantisi değildir.' : 'Slider sınırları arayüz içindir; doğrulanmış model eğitim aralığı değildir.' }}</p></div>
                <div class="card-body lab-parameter-body">
                    <details class="lab-rod-control lab-parameter-group border rounded mb-2" open><summary class="fw-semibold px-3 py-2">Kontrol çubukları</summary><div class="px-3 pb-2"><div class="small text-body-secondary">Geometri animasyonu ve kullanici istegiyle model girdisi</div>
                        <div class="mt-2"><label class="form-label fw-semibold" for="lab-insertion">Kontrol çubuğu sokulması <output id="lab-insertion-value" for="lab-insertion">0%</output></label><input class="form-range" type="range" id="lab-insertion" min="0" max="100" step="1" value="0" title="%0 tamamen çekilmiş, %100 tamamen sokulmuş"><div class="d-flex justify-content-between text-body-secondary"><span>%0 · tamamen çekilmiş</span><span>%100 · tamamen sokulmuş</span></div></div>
                    </div></details>
                    <form id="lab-form" novalidate>
                        <div id="lab-parameters"></div>
                        <p class="small text-body-secondary">Pelet capi APIye yaricap olarak gonderilir. Basinç icin dogrulanmis slider araligi yoktur. Slider hareketi tahmin baslatmaz.</p>
                        <button class="btn btn-primary w-100" type="submit">Tahmin Et</button>
                        <div id="lab-form-status" class="small mt-3" role="status" aria-live="polite"></div>
                        @if($v2)<div id="lab-domain-preview" class="small text-warning mt-2" role="status" hidden></div>@endif
                    </form>
                </div>
            </section>
        </div>

        <div class="lab-results-column">
            <section class="card mb-4 lab-scene-card" id="lab-studio">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div><h2 class="h5 mb-1">Reactor Studio</h2><p id="lab-view-description" class="text-body-secondary mb-0">17×17 BEAVRS referans yerleşimi · 264 yakıt, 24 kılavuz, 1 enstrümantasyon</p></div>
                    <div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" id="lab-reset-view" type="button">Kamerayı sıfırla</button><button class="btn btn-sm btn-outline-primary" id="lab-fullscreen" type="button" aria-pressed="false">Tam ekran</button></div>
                </div>
                <div class="card-body">
                    <div id="lab-field-source-controls" class="d-flex flex-wrap align-items-center gap-2 mb-3"><label class="form-label mb-0" for="lab-field-source">Alan veri kaynağı</label><select id="lab-field-source" class="form-select form-select-sm w-auto"><option value="demo">Sentetik DEMO</option><option value="raw" disabled>GERÇEK MODEL HAM TAHMİNİ (tahmin bekleniyor)</option></select></div>
                    <div id="lab-raw-field-warning" class="small text-primary mb-2" hidden>Araştırma modeli — ham çıktı. <a href="{{ route('model-data') }}">Kapsam ve sınırlılıklar</a></div>
                    <div id="lab-view-switcher" class="btn-group mb-3" role="group" aria-label="Görünüm modu">
                        <input type="radio" class="btn-check" name="lab-view" id="lab-view-geometry" value="geometry" checked><label class="btn btn-outline-primary" for="lab-view-geometry">Reaktör geometrisi</label>
                        <input type="radio" class="btn-check" name="lab-view" id="lab-view-energy" value="energy"><label class="btn btn-outline-primary" for="lab-view-energy">Enerji dağılımı · DEMO</label>
                        <input type="radio" class="btn-check" name="lab-view" id="lab-view-conversion" value="conversion"><label class="btn btn-outline-primary" for="lab-view-conversion">Enerji Dönüşümü</label>
                    </div>
                    <section id="lab-energy-conversion" class="energy-conversion rounded border" hidden aria-label="Eğitim amaçlı enerji dönüşümü şeması">
                        <div class="energy-heading"><div><span class="energy-heading-kicker">MCAI / ENERJİ DÖNÜŞÜMÜ</span><strong>Eğitim amaçlı çevrim şeması</strong></div><div class="energy-heading-actions"><span id="energy-fullscreen-status" class="energy-fullscreen-status" role="status" aria-live="polite"></span><span class="energy-system-status"><i aria-hidden="true"></i> TEMSİLİ GÖSTERİM</span><button id="energy-fullscreen" class="btn btn-sm btn-outline-light" type="button" aria-pressed="false">Tam ekran</button></div></div>
                        <div class="energy-diagram-scroll"><svg class="energy-diagram" viewBox="0 0 1200 560" role="group" aria-label="Ayrı birincil ve ikincil su çevrimleri ve elektrik üretimi">
    <defs>
        <marker id="energy-arrow-hot" markerUnits="userSpaceOnUse" markerWidth="9" markerHeight="9" refX="7" refY="4.5" orient="auto"><path d="M1 1 L7 4.5 L1 8" fill="none" stroke="#e2a273" stroke-width="1.3"/></marker>
        <marker id="energy-arrow-cold" markerUnits="userSpaceOnUse" markerWidth="9" markerHeight="9" refX="7" refY="4.5" orient="auto"><path d="M1 1 L7 4.5 L1 8" fill="none" stroke="#74baca" stroke-width="1.3"/></marker>
        <marker id="energy-arrow-steam" markerUnits="userSpaceOnUse" markerWidth="9" markerHeight="9" refX="7" refY="4.5" orient="auto"><path d="M1 1 L7 4.5 L1 8" fill="none" stroke="#d5e2e9" stroke-width="1.3"/></marker>
    </defs>
    <rect class="energy-canvas" x="22" y="52" width="1156" height="430" rx="16"/>
    <path class="energy-zone energy-zone-primary" d="M38 52 H504 V482 H38 Q22 482 22 466 V68 Q22 52 38 52 Z"/>
    <path class="energy-zone energy-zone-secondary" d="M504 52 H1162 Q1178 52 1178 68 V466 Q1178 482 1162 482 H504 Z"/>
    <path class="energy-zone-boundary" d="M504 114 V463"/>
    <text class="energy-zone-label" x="48" y="84">01 / BİRİNCİL SOĞUTMA DEVRESİ</text>
    <text class="energy-zone-label" x="620" y="84">02 / İKİNCİL BUHAR ÇEVRİMİ</text>
    <text class="energy-zone-note" x="48" y="106">Kapalı çevrim · reaktör → ısı değiştirici</text>
    <text class="energy-zone-note" x="620" y="106">Ayrı kapalı çevrim · su karışmaz</text>

    <path class="energy-flow-track hot" d="M219 198 H330 V160 H454" marker-end="url(#energy-arrow-hot)"/>
    <path class="energy-flow-pulse hot" d="M219 198 H330 V160 H454"/>
    <path class="energy-flow-track cold" d="M454 340 H330 V390 H219" marker-end="url(#energy-arrow-cold)"/>
    <path class="energy-flow-pulse cold" d="M454 340 H330 V390 H219"/>
    <path class="energy-flow-track vapor" d="M554 180 H660 V177 H755" marker-end="url(#energy-arrow-steam)"/>
    <path class="energy-flow-pulse vapor" d="M554 180 H660 V177 H755"/>
    <path class="energy-flow-track vapor" d="M820 220 V306 H837 V340" marker-end="url(#energy-arrow-steam)"/>
    <path class="energy-flow-pulse vapor" d="M820 220 V306 H837 V340"/>
    <path class="energy-flow-track cold" d="M755 388 H668 V442 H580 V337 H554" marker-end="url(#energy-arrow-cold)"/>
    <path class="energy-flow-pulse cold" d="M755 388 H668 V442 H580 V337 H554"/>
    <path class="energy-electric-track" d="M1052 184 H1133"/>
    <path class="energy-electric-pulse" d="M1052 184 H1133"/>
    <circle class="energy-steam-particle" r="2.8"/><circle class="energy-steam-particle second" r="2.4"/>
    <text class="energy-flow-label hot-text" x="270" y="144">SICAK GİDİŞ</text>
    <text class="energy-flow-label cold-text" x="266" y="418">SOĞUK DÖNÜŞ</text>
    <text class="energy-flow-label vapor-text" x="649" y="153">BUHAR</text>
    <text class="energy-flow-label cold-text" x="607" y="467">BESLEME SUYU</text>
    <text class="energy-flow-label electric-text" x="1064" y="164">ELEKTRİK</text>

    <g class="energy-component" role="button" tabindex="0" data-component="reactor" aria-label="Reaktör kabı">
        <path class="energy-vessel" d="M109 170 Q109 147 134 147 H192 Q217 147 217 170 V363 Q217 385 194 395 H132 Q109 385 109 363 Z"/>
        <path class="energy-vessel-cap" d="M108 177 H218 M119 161 H207 M108 363 H218"/>
        <rect class="energy-core" x="129" y="222" width="67" height="105" rx="6"/>
        <path class="energy-core-lines" d="M143 236 V313 M162 236 V313 M181 236 V313"/>
        <circle class="energy-port hot" cx="219" cy="198" r="5"/><circle class="energy-port cold" cx="219" cy="390" r="5"/>
        <text x="163" y="435" text-anchor="middle">REAKTÖR KABI</text><text class="energy-caption" x="163" y="454" text-anchor="middle">temsili yakıt bölgesi</text>
    </g>
    <g class="energy-component" role="button" tabindex="0" data-component="steam" aria-label="Buhar jeneratörü">
        <rect class="energy-shell" x="454" y="137" width="100" height="226" rx="28"/>
        <path class="energy-shell-detail" d="M454 181 H554 M454 325 H554 M503 184 V324"/>
        <path class="energy-exchanger-primary" d="M469 202 H485 V222 H469 V242 H485 V262 H469 V282 H485 V304"/>
        <path class="energy-exchanger-secondary" d="M521 200 H538 V222 H521 V242 H538 V262 H521 V282 H538 V302"/>
        <circle class="energy-port hot" cx="454" cy="160" r="5"/><circle class="energy-port cold" cx="454" cy="340" r="5"/>
        <circle class="energy-port vapor" cx="554" cy="180" r="5"/><circle class="energy-port cold" cx="554" cy="337" r="5"/>
        <text x="504" y="403" text-anchor="middle">BUHAR JENERATÖRÜ</text>
        <text class="energy-caption" x="504" y="422" text-anchor="middle">ısı geçer · su karışmaz</text>
    </g>
    <g class="energy-component" role="button" tabindex="0" data-component="turbine" aria-label="Buhar türbini">
        <path class="energy-turbine-shell" d="M755 145 L872 161 V207 L755 222 Z"/>
        <path class="energy-shell-detail" d="M759 148 V220 M869 162 V207"/>
        <g class="energy-turbine-rotor"><circle cx="810" cy="183" r="20"/><path d="M810 163 V203 M790 183 H830 M797 170 L823 196 M823 170 L797 196"/></g>
        <path class="energy-shaft" d="M873 183 H920"/>
        <text x="812" y="256" text-anchor="middle">TÜRBİN</text><text class="energy-caption" x="812" y="275" text-anchor="middle">temsili mekanik hareket</text>
    </g>
    <g class="energy-component" role="button" tabindex="0" data-component="generator" aria-label="Elektrik jeneratörü">
        <rect class="energy-shell" x="920" y="145" width="132" height="76" rx="15"/>
        <circle class="energy-stator" cx="985" cy="183" r="25"/><circle class="energy-generator-core" cx="985" cy="183" r="12"/>
        <path class="energy-stator-mark" d="M985 154 V160 M985 206 V212 M956 183 H962 M1008 183 H1014"/>
        <text x="986" y="256" text-anchor="middle">JENERATÖR</text><text class="energy-caption" x="986" y="275" text-anchor="middle">temsili elektrik çıkışı</text>
    </g>
    <g class="energy-component" role="button" tabindex="0" data-component="condenser" aria-label="Kondenser">
        <rect class="energy-shell" x="755" y="340" width="164" height="95" rx="14"/>
        <path class="energy-condenser-tubes" d="M775 362 H899 M775 373 H899 M775 384 H899 M775 395 H899 M775 406 H899"/>
        <circle class="energy-port cold" cx="755" cy="388" r="5"/>
        <text x="837" y="466" text-anchor="middle">KONDENSER</text>
    </g>
    <text class="energy-transfer-label" x="600" y="307">ISI AKTARIMI →</text>
    <text class="energy-bottom-note" x="48" y="521">BEAVRS / 193 DEMET · EŞİT GÜÇ PAYLAŞIMI VARSAYIMI</text>
    <text class="energy-bottom-note" x="1155" y="521" text-anchor="end">HESAPLANMIŞ İŞLETME TELEMETRİSİ DEĞİLDİR</text>
</svg></div>
                        <p class="energy-diagram-note">Çizimdeki akış, buhar, kanat ve elektrik efektleri temsildir; hızları fiziksel debi veya RPM değildir. Bileşene tıklayarak görevini inceleyin.</p>
                    </section>
                    <div id="lab-volume" class="lab-volume rounded border" aria-label="Etkileşimli 3B alan"><canvas id="lab-volume-canvas"></canvas><div id="lab-three-geometry" class="lab-three-geometry" hidden></div><span class="lab-scene-badge badge bg-label-warning">Temsili animasyon</span><div class="lab-axis-legend" aria-hidden="true">X → &nbsp; Y ↗ &nbsp; Z ↑</div></div>
                    <section id="lab-energy-panel" class="energy-panel mt-3" hidden aria-label="Enerji dönüşümü varsayımları ve sonuçları">
                        <div class="energy-mode-switch mb-3" role="group" aria-label="Enerji hesaplama modu">
                            <label><input type="radio" name="energy-mode" value="fixed" checked> Sabit Güç</label>
                            <label><input type="radio" name="energy-mode" value="neutronic"> Nötronik Etki · Eğitimsel</label>
                        </div>
                        <div id="energy-neutronic-settings" class="energy-neutronic-settings rounded border p-3 mb-3" hidden>
                            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center"><div><strong>Referans senaryo</strong><div id="energy-reference" class="small text-body-secondary" aria-live="polite">Referans seçilmedi.</div></div><div class="d-flex gap-2"><button id="energy-set-reference" type="button" class="btn btn-sm btn-outline-primary" disabled>Aktif tahmini referans yap</button><button id="energy-clear-reference" type="button" class="btn btn-sm btn-outline-secondary" disabled>Referansı kaldır</button></div></div>
                            <div id="energy-reference-scenario" class="small text-body-secondary mt-1"></div>
                            <div class="mt-3 energy-sensitivity-control"><label class="form-label energy-control-label" for="energy-sensitivity"><span>Eğitimsel duyarlılık S (boyutsuz, kalibre edilmemiş)</span><output id="energy-sensitivity-value" for="energy-sensitivity">5</output></label><input id="energy-sensitivity" class="form-range" type="range" min="0" max="20" step="0.5" value="5"></div>
                            <div id="energy-neutronic-status" class="small mt-2" role="status" aria-live="polite">Aktif MCAI tahmini ve kullanıcı tarafından sabitlenmiş referans gerekli.</div>
                            <div id="energy-neutronic-values" class="small mt-2" hidden><span id="energy-rho-delta"></span> · <span id="energy-power-factor"></span></div>
                            <p class="small text-body-secondary mb-0 mt-2">Güç çarpanı 0–2 arasında yalnızca görselleştirme için sınırlandırılır; fiziksel güvenlik sınırı değildir. Bu bağıntı nokta kinetiği çözümü değildir.</p>
                        </div>
                        <div class="row g-3"><div class="col-12 col-lg-8"><div class="row g-3">
                            <div class="col-md-4"><label class="form-label energy-control-label" for="energy-power"><span>Başlangıç termal gücü</span><output data-energy="power">50%</output></label><input id="energy-power" class="form-range" type="range" min="0" max="100" step="1" value="50"><div class="small text-body-secondary">BEAVRS ortalama demet gücünün yüzdesi</div></div>
                            <div class="col-md-4"><label class="form-label energy-control-label" for="energy-hours"><span>Çalışma süresi</span><output data-energy="hours">8 saat</output></label><input id="energy-hours" class="form-range" type="range" min="1" max="24" step="1" value="8"></div>
                            <div class="col-md-4"><label class="form-label energy-control-label" for="energy-efficiency"><span>Çevrim verimi</span><output data-energy="efficiency">%33</output></label><input id="energy-efficiency" class="form-range" type="range" min="20" max="40" step="1" value="33"><div class="small text-body-secondary">Kullanıcı varsayımı; tesis ölçümü değil</div></div>
                        </div><div class="d-flex gap-2 mt-3"><button id="energy-animation-toggle" class="btn btn-sm btn-outline-primary" type="button" aria-pressed="false">Animasyonu durdur</button><button id="energy-reset" class="btn btn-sm btn-outline-secondary" type="button">Sıfırla</button></div></div>
                        <div class="col-12 col-lg-4"><div id="energy-component-detail" class="energy-detail rounded p-3 h-100" aria-live="polite">Bilgi için şemadaki bir bileşeni seçin.</div></div></div>
                        <div id="energy-result-mode" class="small fw-semibold text-body-secondary mt-3" role="status" aria-live="polite">Sabit güç varsayımı</div>
                        <div class="row g-2 mt-2 energy-results"><div class="col-sm-6 col-xl-3"><div class="rounded border p-2"><small>Termal güç</small><strong data-energy="thermal-mw"></strong></div></div><div class="col-sm-6 col-xl-3"><div class="rounded border p-2"><small>Termal enerji</small><strong data-energy="thermal-mwh"></strong></div></div><div class="col-sm-6 col-xl-3"><div class="rounded border p-2"><small>Elektrik eşdeğeri</small><strong data-energy="electric-mwh"></strong></div></div><div class="col-sm-6 col-xl-3"><div class="rounded border p-2"><small>Kalan termal enerji</small><strong data-energy="remaining-mwh"></strong></div></div></div>
                        <div class="energy-prediction mt-3 rounded border p-3"><strong>Aktif MCAI tahmini</strong><div id="energy-mcai-prediction" class="small mt-1" aria-live="polite">Henüz MCAI tahmini yapılmadı.</div><small class="text-body-secondary">k-effective Sabit Güç hesabına girmez; eğitimsel modda yalnızca varsayımsal reaktivite tepkisi kullanılır. Ham kappa-fission alanı mutlak güç dağıtımı için kullanılmaz.</small></div>
                        <section class="energy-field-summary rounded border p-3 mt-3" aria-label="Ham 3B alan özeti"><strong>Ham kappa-fission alanı · [z,y,x]</strong><div id="energy-field-status" class="small text-body-secondary mt-1">Aktif tahmin bekleniyor.</div><div id="energy-field-metrics" class="small mt-2" hidden></div><div id="energy-axial-chart" class="energy-axial-chart mt-2" role="img" aria-label="Eksenel katman toplamları" hidden></div><small class="text-body-secondary">Katman toplamları işaretli ham değerlerden alınır; turuncu pozitif, mavi negatif toplamı gösterir. Negatif voxeller korunur. Yerel MW veya fiziksel olarak normalize edilmiş güç değildir.</small></section>
                        <p class="small text-body-secondary mt-3 mb-0">Nötronik Etki modu, MCAI'nin k-effective tahmininden hesaplanan reaktivite farkını kullanıcı tanımlı bir duyarlılık katsayısıyla temsili güce dönüştürür. Bu sonuç OpenMC güç hesabı, zaman bağımlı reaktör kinetiği çözümü veya gerçek tesis gücü tahmini değildir.</p>
                        <p class="small text-body-secondary mt-3 mb-0">Bu modül BEAVRS referans bilgileri (3411 MWt, 193 demet) ve seçilen güç, süre ve verim varsayımlarıyla enerji dönüşümünü eğitim amaçlı gösterir. Demet başına yaklaşık 17,67 MWt eşit paylaşım ortalamasıdır; güvenli maksimum güç değildir. Gerçek reaktör işletim simülasyonu değildir. Buhar basıncı/sıcaklığı, debi, RPM, reaktör kinetiği ve şebeke yükü hesaplanmaz.</p>
                    </section>
                    <div id="lab-scene-controls"><div id="lab-geometry-legend" class="lab-geometry-legend small mt-2" aria-label="Geometri renkleri">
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
                </div>
            </section>

            <section class="card mb-4 lab-kinetics-card" id="lab-kinetics" aria-label="Eğitimsel nokta kinetiği">
                <div class="card-body"><details id="kinetics-details"><summary class="fw-semibold">Eğitimsel nokta kinetiği · ayrı fizik modeli</summary>
                    <p class="small text-body-secondary mt-3">Tek gecikmiş nötron grubu: dn/dt = ((ρ−β)/Λ)n + λC; dC/dt = (β/Λ)n − λC. β=0,0065, λ=0,08 s⁻¹, Λ=0,001 s eğitimsel varsayımlardır; MCAI modelinden veya OpenMC'den kalibre edilmedi. Başlangıç: n=1, C=β/(Λλ). Küçük ±20 pcm adımı t=2 s'de uygulanır; 0–60 s aralığı Δt=0,02 s örtük Euler ile çözülür.</p>
                    <p class="small text-body-secondary">Grafiklerdeki normalize güç nötron popülasyonuna orantılı kabul edilir. Bu model tek 17×17 demet için üretilen k-effective tahmininden, SCADA'nın MW/MWh hesabından ve gerçek işletme geçişlerinden bağımsızdır.</p>
                    <div class="row g-2 align-items-end mb-2"><div class="col-sm-5"><label class="form-label" for="kinetics-preset">Küçük eğitim senaryosu</label><select class="form-select" id="kinetics-preset"><option value="critical">Kritik denge (0 pcm)</option><option value="positive">Küçük pozitif adım (+20 pcm)</option><option value="negative">Küçük negatif adım (−20 pcm)</option></select></div><div class="col-sm-3"><label class="form-label" for="kinetics-speed">Grafik oynatma hızı</label><select class="form-select" id="kinetics-speed"><option value="1">1×</option><option value="5" selected>5×</option><option value="10">10×</option><option value="20">20×</option></select></div><div class="col-sm-4 d-flex flex-wrap gap-2"><button class="btn btn-sm btn-primary" id="kinetics-start" type="button">Başlat</button><button class="btn btn-sm btn-outline-secondary" id="kinetics-pause" type="button">Duraklat</button><button class="btn btn-sm btn-outline-secondary" id="kinetics-reset" type="button">Sıfırla</button></div></div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 small mb-3"><span id="kinetics-status" role="status" aria-live="polite">Kritik denge hazır. Başlat ile zaman eksenini oynatın.</span><span id="kinetics-clock">0,0 / 60 s</span></div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><div class="kinetics-chart"><div>Normalize güç <output data-kinetics-value="normalizedPower">1,0000</output></div><canvas data-kinetics-chart="normalizedPower" aria-label="Normalize güç zaman grafiği"></canvas></div></div>
                        <div class="col-12 col-md-6"><div class="kinetics-chart"><div>Reaktivite <output data-kinetics-value="reactivity">0 pcm</output></div><canvas data-kinetics-chart="reactivity" aria-label="Reaktivite zaman grafiği"></canvas></div></div>
                        <div class="col-12 col-md-6"><div class="kinetics-chart"><div>Normalize nötron popülasyonu <output data-kinetics-value="normalizedNeutrons">1,0000</output></div><canvas data-kinetics-chart="normalizedNeutrons" aria-label="Normalize nötron popülasyonu zaman grafiği"></canvas></div></div>
                        <div class="col-12 col-md-6"><div class="kinetics-chart"><div>Normalize gecikmiş nötron öncülleri <output data-kinetics-value="normalizedPrecursors">1,0000</output></div><canvas data-kinetics-chart="normalizedPrecursors" aria-label="Normalize öncül yoğunluğu zaman grafiği"></canvas></div></div>
                    </div>
                </details></div>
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
                    @if($v2)
                    <div id="lab-v2-risk" class="border rounded p-3 mt-3" hidden>
                        <h3 class="h6 mb-2">Göreli hesap önceliği · S6 / S9</h3>
                        <div class="row g-3"><div class="col-6"><span class="small text-body-secondary">S6 · alan</span><strong id="lab-risk-s6" class="d-block">—</strong></div><div class="col-6"><span class="small text-body-secondary">S9 · birleşik</span><strong id="lab-risk-s9" class="d-block">—</strong></div></div>
                        <p id="lab-domain-result" class="small mt-2 mb-1"></p>
                        <div id="lab-mc-recommendation" class="alert p-3 mt-3 mb-0" role="status" hidden>
                            <div class="d-flex align-items-start gap-3">
                                <i id="lab-mc-icon" class="icon-base ti tabler-info-circle icon-lg flex-shrink-0" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <h4 class="h6 mb-2">Adaptif Monte Carlo değerlendirmesi</h4>
                                    <div><span id="lab-mc-priority" class="badge mb-2"></span></div>
                                    <strong id="lab-mc-title" class="d-block fs-5 mb-2"></strong>
                                    <p id="lab-mc-reason" class="small mb-2"></p>
                                    <details class="small">
                                        <summary class="fw-semibold">Değerlendirme yöntemi</summary>
                                        <p class="mt-2 mb-0">Keşifsel arayüz işareti: S6 veya S9 ≥ 0,80. Canlı eşik doğrulanmadı; hata olasılığı, güvenlik ölçütü veya otomatik hesaplama kararı değildir. OpenMC koşusu başlatılmaz.</p>
                                    </details>
                                </div>
                            </div>
                        </div>
                        <p class="small text-body-secondary mb-0">OOF referansındaki kalibre edilmemiş göreli sıralar; hata olasılığı veya güvenlik kararı değildir.</p>
                    </div>
                    @endif
                    <p class="small text-body-secondary mt-3 mb-0">5 katlı CV · k<sub>eff</sub> OOF MAE <strong>{{ number_format($model['selection']['keff']['cv_mae'], 6, ',', '') }}</strong> · 3B alan OOF bağıl L2 <strong>{{ number_format($model['selection']['field']['cv_relative_l2'], 6, ',', '') }}</strong>. Bunlar tekil tahmin belirsizliği değildir.</p>
                    <details class="small mt-3"><summary class="fw-semibold">Modelin Kapsamı ve Sınırlılıkları</summary><p class="mt-2 mb-1">{{ $v2 ? 'Belirsizlik kalibrasyonu yapılmadı. S6/S9 göreli öncelik göstergeleridir; otomatik Monte Carlo yönlendirmesi başlatılmaz.' : 'Belirsizlik kalibrasyonu, eğitim kapsamına yakınlık değerlendirmesi ve adaptif Monte Carlo yönlendirmesi henüz uygulanmıyor.' }} Ham alan negatif voxel içerebilir; fiziksel kısıtlı son işleme ve yeni senaryolar için doğrulanmış yakıt maskesi yoktur.</p><p class="mb-0">Tek 17×17 demet için araştırma aracıdır; gerçek reaktör işletimi ve güvenlik kararları için kullanılmaz. <a href="{{ route('model-data') }}">Yöntem ve tüm bilimsel sınırlılıklar</a></p></details>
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
                    @if($v2)
                    <section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Global SHAP açıklaması</h2><p class="text-body-secondary mb-0">960 geliştirme kaydı · güncel tahmine ait değil</p></div><div class="card-body">
                        <h3 class="h6">k<sub>eff</sub> · %15/%85 ensemble</h3>
                        @include('research.shap-bars', ['rows' => $v2['shap']['keff'], 'color' => 'primary'])
                        <details class="mt-3"><summary class="fw-semibold">3B alan katkı payları</summary><div class="mt-3">@include('research.shap-bars', ['rows' => $v2['shap']['field'], 'color' => 'info'])</div></details>
                        <p class="small text-body-secondary mt-3 mb-0">Ortalama mutlak model katkıları; nedensellik veya hata olasılığı değildir. <a href="{{ route('model-data') }}">Kayıtlı SHAP örnekleri</a></p>
                    </div></section>
                    @else
                    <section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Model açıklaması</h2><p class="text-body-secondary mb-0">SHAP parametre etkileri</p></div><div class="card-body d-flex align-items-center"><div class="text-body-secondary"><i class="icon-base ti tabler-chart-bar icon-md mb-2" aria-hidden="true"></i><p class="mb-1 fw-semibold">Model açıklaması bekleniyor</p><p class="small mb-0">SHAP verileri henüz sağlanmıyor; bu panel gerçek açıklama bekliyor.</p></div></div></section>
                    @endif
                </div>
            </div>
            @if($v2)
            <section class="card mt-4"><div class="card-header"><h2 class="h5 mb-1">Kayıtlı açıklama örnekleri</h2><p class="text-body-secondary mb-0">Dört geliştirme senaryosu · canlı tahmin veya OpenMC hedefi değildir</p></div>
                <div class="card-body"><div class="row g-3">
                @foreach($v2['shap']['examples'] as $example)
                    <div class="col-6 col-xl-3"><div class="border rounded p-3 h-100"><div class="small text-body-secondary">{{ ['low'=>'Düşük giriş','middle'=>'Orta giriş','high'=>'Yüksek giriş','largest_k_model_disagreement'=>'En büyük model uyuşmazlığı'][$example['rule']] }}</div><strong>{{ number_format($example['prediction'], 6, ',', '') }}</strong><div class="small">Giriş: %{{ number_format($example['insertion_percent'], 2, ',', '') }}</div><a href="{{ route('model-data') }}" class="small">SHAP grafiği</a></div></div>
                @endforeach
                </div></div>
            </section>
            @else
            <section class="card mt-4"><div class="card-header"><h2 class="h5 mb-0">Senaryo karşılaştırması</h2></div><div class="card-body text-body-secondary">Karşılaştırılacak kayıtlı senaryo verisi bekleniyor.</div></section>
            @endif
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
