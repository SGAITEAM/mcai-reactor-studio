import { buildScenario, outsideObservedBounds } from './parameters.js';
import { monteCarloRecommendation } from './mc-recommendation.js';

export function mountPrediction(root, controls, insertion, { onPrediction, onInvalidated } = {}) {
    const form = document.getElementById('lab-form');
    const status = document.getElementById('lab-form-status');
    const button = form.querySelector('button[type="submit"]');
    const values = Object.fromEntries(['keff', 'version', 'method'].map(key =>
        [key, document.querySelector(`#lab-results [data-result="${key}"]`)]));
    const fieldSummary = document.getElementById('lab-raw-field-summary');
    const download = document.getElementById('lab-download-raw-field');
    const riskPanel = document.getElementById('lab-v2-risk');
    const domainPreview = document.getElementById('lab-domain-preview');
    const bounds = root.dataset.researchBounds ? JSON.parse(root.dataset.researchBounds) : null;
    const labels = {
        u235_enrichment_wt_percent: 'U-235 zenginliği', fuel_temperature_K: 'Yakıt sıcaklığı',
        moderator_temperature_K: 'Moderatör sıcaklığı', coolant_pressure_MPa: 'Soğutucu basıncı',
        elemental_boron_ppm: 'Elementel bor', pin_pitch_cm: 'Pin aralığı',
        pellet_radius_cm: 'Pelet yarıçapı', insertion_percent: 'Kontrol çubuğu girişi'
    };
    function previewDomain() {
        if (!domainPreview) return;
        let outside = [];
        try { outside = outsideObservedBounds(buildScenario(controls, insertion), bounds); }
        catch { /* Input validation is handled by submit. */ }
        domainPreview.hidden = outside.length === 0;
        domainPreview.textContent = outside.length ? 'Gözlenen kapsam dışında: ' + outside.map(k => labels[k] || k).join(', ') : '';
    }
    function renderRisk(body) {
        if (!riskPanel) return;
        const risk = body.risk_indicators;
        if (!risk) { riskPanel.hidden = true; return; }
        const fmt = n => Number(n).toFixed(3).replace('.', ',');
        document.getElementById('lab-risk-s6').textContent = fmt(risk.field_risk_percentile);
        document.getElementById('lab-risk-s9').textContent = fmt(risk.keff_risk_percentile);
        const outside = body.feature_domain_information?.outside_observed_development_features ?? [];
        const domain = document.getElementById('lab-domain-result');
        domain.textContent = outside.length
            ? 'Gözlenen geliştirme kapsamı dışında: ' + outside.map(k => labels[k] || k).join(', ')
            : 'Girdiler gözlenen min–maks içinde; fiziksel geçerlilik garantisi değildir.';
        domain.className = 'small mt-2 mb-1 ' + (outside.length ? 'text-warning' : 'text-body-secondary');
        const recommendation = monteCarloRecommendation(body);
        const recommendationBox = document.getElementById('lab-mc-recommendation');
        recommendationBox.hidden = !recommendation;
        if (recommendation) {
            const tone = { outside: 'danger', review: 'warning', unmarked: 'info' }[recommendation.level];
            recommendationBox.className = 'alert alert-' + tone + ' p-3 mt-3 mb-0';
            const icon = { outside: 'tabler-alert-circle', review: 'tabler-alert-triangle', unmarked: 'tabler-info-circle' }[recommendation.level];
            document.getElementById('lab-mc-icon').className = 'icon-base ti ' + icon + ' icon-lg flex-shrink-0';
            const badge = document.getElementById('lab-mc-priority');
            badge.className = 'badge bg-' + tone + ' mb-2';
            badge.textContent = recommendation.priority;
            document.getElementById('lab-mc-title').textContent = recommendation.title;
            document.getElementById('lab-mc-reason').textContent = recommendation.reason;
        }
        riskPanel.hidden = false;
    }
    let rawField = null;
    download.addEventListener('click', () => {
        if (!rawField) return;
        const url = URL.createObjectURL(new Blob([JSON.stringify(rawField)], { type: 'application/json' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'mcai-raw-kappa-fission-zyx.json';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
    let generation = 0;
    const reset = () => {
        generation++;
        onInvalidated?.();
        Object.values(values).forEach(node => { node.textContent = 'Veri bekleniyor'; });
        rawField = null;
        download.hidden = true;
        if (riskPanel) riskPanel.hidden = true;
        fieldSummary.textContent = 'Ham 20×17×17 alan: tahmin bekleniyor. Görselleştirmede demo verisi kullanılıyor.';
        root.dataset.prediction = 'pending';
    };
    for (const control of [...controls.values(), insertion]) control.addEventListener('input', () => {
        reset();
        status.textContent = 'Girdiler değişti. Yeni tahmin için Tahmin Et düğmesine basın.';
        status.className = 'small mt-3 text-info';
        previewDomain();
    });
    previewDomain();

    form.addEventListener('submit', async event => {
        event.preventDefault();
        let scenario;
        try { scenario = buildScenario(controls, insertion); }
        catch (error) {
            reset();
            status.className = 'small mt-3 text-danger';
            status.textContent = error.message;
            return;
        }
        reset();
        const requestGeneration = generation;
        status.className = 'small mt-3 text-info';
        status.textContent = 'Gerçek model servisi yanıtı bekleniyor…';
        button.disabled = true;
        try {
            const response = await fetch(root.dataset.predictUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                credentials: 'same-origin',
                body: JSON.stringify({ scenario }),
            });
            const body = await response.json();
            if (requestGeneration !== generation) return;
            if (!response.ok) throw new Error(response.status === 422
                ? (Object.values(body.errors || {}).flat()[0] || body.message || 'Girdiler reddedildi.')
                : (body.message || `Servis hatası (${response.status}).`));
            if (body.status !== 'PROVISIONAL_EXPLORATORY' || !Number.isFinite(body.keff) ||
                !Array.isArray(body.field_shape_zyx) || body.field_shape_zyx.join(',') !== '20,17,17' ||
                !Number.isInteger(body.negative_voxel_count)) throw new Error('Beklenmeyen model yanıtı.');
            values.keff.textContent = body.keff.toFixed(7);
            values.version.textContent = `${body.package_version} · Araştırma modeli`;
            values.method.textContent = body.package_version === '0.2.0'
                ? '%15 XGBoost + %85 CatBoost; 3B: PCA12 + CatBoost'
                : '%50 XGBoost + %50 CatBoost; 3B: PCA12 + CatBoost';
            rawField = { shape_zyx: body.field_shape_zyx, values_zyx: body.raw_normalized_kappa_fission_zyx,
                status: body.status, package_version: body.package_version, negative_voxel_count: body.negative_voxel_count,
                note: 'Araştırma modeli ham çıktısı; kırpma, maske ve yeniden normalizasyon uygulanmaz. Bağımsız fiziksel kabul değerlendirmesi yoktur.' };
            if (body.model_version) rawField.model_version = body.model_version;
            download.hidden = false;
            fieldSummary.textContent = `Ham 3B tahmin: 20×17×17 [z,y,x]; ${body.negative_voxel_count} negatif voxel. Görselleştirmede demo verisi kullanılıyor.`;
            onPrediction?.(body, scenario);
            renderRisk(body);
            root.dataset.prediction = 'real-provisional';
            status.className = 'small mt-3 text-success';
            status.textContent = 'OpenMC referanslarıyla değerlendirilmiş araştırma modelinin ham tahmini alındı.';
        } catch (error) {
            if (requestGeneration !== generation) return;
            reset();
            status.className = 'small mt-3 text-danger';
            status.textContent = error.message || 'Tahmin servisine erişilemedi.';
        } finally { button.disabled = false; }
    });
    return {
        setFieldSource(source) {
            if (!rawField) return;
            const display = source === 'raw-ml-prediction'
                ? 'OpenMC tabanlı vekil modelin ham 3B tahmini görüntüleniyor.'
                : 'Görselleştirmede demo verisi kullanılıyor.';
            fieldSummary.textContent = `Ham 3B tahmin: 20×17×17 [z,y,x]; ${rawField.negative_voxel_count} negatif voxel. ${display}`;
        },
    };
}
