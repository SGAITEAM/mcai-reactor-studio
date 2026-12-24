@extends('layouts.app')
@section('title', 'Genel Bakış | MCAI')
@section('content')
@php($r = $model['research_v2'])
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><h1 class="h3 mb-1">MCAI araştırma özeti</h1><p class="text-body-secondary mb-0">1.024 OpenMC senaryosu · 17 × 17 yakıt demeti</p></div>
    <span class="badge bg-label-primary px-3 py-2">v{{ $model['package_version'] }} · Keşifsel model</span>
</header>
<div class="alert alert-info mb-4">Bu sayfa kayıtlı araştırma sonuçlarını gösterir; canlı servis durumu veya fiziksel kabul değerlendirmesi değildir.</div>
<div class="row g-3 mb-4">
    @foreach([
        ['Toplam OpenMC senaryosu', $r['counts']['total'], 'tabler-atom', 'primary'],
        ['Geliştirme havuzu', $r['counts']['development'], 'tabler-database', 'info'],
        ['Ayrı birincil test', $r['counts']['independent_test'], 'tabler-checklist', 'success'],
        ['5 katlı OOF', $r['counts']['fold_validation'].' / kat', 'tabler-chart-dots-3', 'warning'],
    ] as [$label, $value, $icon, $color])
    <div class="col-6 col-xl-3"><section class="card h-100"><div class="card-body">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2"><span class="small text-body-secondary">{{ $label }}</span><i class="icon-base ti {{ $icon }} text-{{ $color }} icon-md" aria-hidden="true"></i></div>
        <strong class="h2 mb-0 d-block">{{ is_int($value) ? number_format($value, 0, ',', '.') : $value }}</strong>
    </div></section></div>
    @endforeach
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Deney tasarımı</h2><p class="text-body-secondary mb-0">Geliştirme ve ayrı test havuzu</p></div><div class="card-body">
        <div class="progress mb-3" style="height:20px" aria-label="960 geliştirme ve 64 ayrı test">
            <div class="progress-bar bg-primary" style="width:50%">512</div>
            <div class="progress-bar bg-info" style="width:43.75%">448</div>
            <div class="progress-bar bg-success" style="width:6.25%" title="64 ayrı birincil test"></div>
        </div>
        @foreach([['primary','Önceki 512 senaryonun tamamı',512],['info','Yeni Sobol geliştirme senaryoları',448],['success','Ayrı Sobol birincil test',64]] as [$color,$name,$n])
            <div class="d-flex justify-content-between border-bottom py-2"><span><i class="ti tabler-circle-filled text-{{ $color }} me-2"></i>{{ $name }}</span><strong>{{ $n }}</strong></div>
        @endforeach
        <p class="small text-body-secondary mt-3 mb-0">960 kaydın her biri 5 katlı doğrulamada bir kez kat dışında kaldı. Ayrı kalibrasyon kümesi yok.</p>
    </div></section></div>
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Dağıtım adayı · OOF</h2><p class="text-body-secondary mb-0">960 geliştirme kaydı, 5 kat</p></div><div class="card-body">
        <div class="row g-3">
            <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">k<sub>eff</sub> MAE</span><div class="h3 my-2">{{ number_format($r['oof']['keff_mae'], 6, ',', '') }}</div><small>%15 XGBoost + %85 CatBoost</small></div></div>
            <div class="col-sm-6"><div class="rounded border p-3 h-100"><span class="small text-body-secondary">Ham 3B bağıl L₂</span><div class="h3 my-2">%{{ number_format(100*$r['oof']['field_relative_l2'], 2, ',', '') }}</div><small>PCA12 + CatBoost</small></div></div>
        </div>
        <p class="small text-body-secondary mt-3 mb-0">Ağırlık seçimi keşifseldir. %15/%85 ensemble için ayrı bağımsız test metriği yayımlanmadı.</p>
    </div></section></div>
</div>
<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-1">64 ayrı senaryoda birincil karşılaştırma</h2><p class="text-body-secondary mb-0">Önceden belirlenmiş sabit yöntemler · Aynı 64 referans</p></div><div class="card-body">
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Ölçüm</th><th>464 eğitim</th><th>960 eğitim</th></tr></thead><tbody>
        <tr><th>k<sub>eff</sub> MAE · %50/%50</th><td>{{ number_format($r['independent_primary']['old_keff_mae'], 6, ',', '') }}</td><td>{{ number_format($r['independent_primary']['new_keff_mae'], 6, ',', '') }}</td></tr>
        <tr><th>Ham 3B bağıl L₂ · PCA12 + CatBoost</th><td>%{{ number_format(100*$r['independent_primary']['old_field_relative_l2'], 2, ',', '') }}</td><td>%{{ number_format(100*$r['independent_primary']['new_field_relative_l2'], 2, ',', '') }}</td></tr>
    </tbody></table></div>
    <p class="small text-body-secondary mt-3 mb-0">3B alan hatası göreli %15,69 azaldı; eşleştirilmiş %95 güven aralığı %8,92–%21,63. Skaler farkın güven aralığı sıfırı içerir. Bu karşılaştırma dağıtım adayının %15/%85 bağımsız test başarısı değildir.</p>
</div></section>
<div class="row g-4">
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Global SHAP · k<sub>eff</sub></h2><p class="text-body-secondary mb-0">960 geliştirme kaydı</p></div><div class="card-body">@include('research.shap-bars', ['rows' => $r['shap']['keff'], 'color' => 'primary'])</div></section></div>
    <div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">Global SHAP · 3B alan</h2><p class="text-body-secondary mb-0">PCA12 + CatBoost</p></div><div class="card-body">@include('research.shap-bars', ['rows' => $r['shap']['field'], 'color' => 'info'])</div></section></div>
</div>
<p class="small text-body-secondary mt-3 mb-0">SHAP payları ortalama mutlak model katkısını ifade eder; fiziksel nedensellik veya tekil tahmin güvenilirliği değildir. <a href="{{ route('model-data') }}">Yöntem, kayıtlı örnekler ve sınırlar</a></p>
@endsection
