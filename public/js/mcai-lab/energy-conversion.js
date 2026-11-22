import { calculateAssemblyEnergy } from './thermal-energy.js';
import { analyzeRawField, educationalResponse, reactivity } from './neutronic-energy.js';

const componentInfo = {
    reactor: ['Reaktör kabı', 'Yakıt bölgesindeki fisyon enerjisi birincil soğutucuya aktarılır.', 'Bu panel demet başına varsayımsal termal gücü hesaplar; sıcaklık ve kinetik hesaplamaz.'],
    steam: ['Buhar jeneratörü', 'Birincil devre ısısı, birbirine karışmayan ikincil devrede buhar üretimine aktarılır.', 'Isı aktarımı çizimde temsilidir; gerçek buhar basıncı veya sıcaklığı hesaplanmaz.'],
    turbine: ['Buhar türbini', 'İkincil buharın enerjisi dönme hareketine aktarılır.', 'Kanat hızı görsel animasyondur; türbin RPM değeri hesaplanmaz.'],
    generator: ['Elektrik jeneratörü', 'Türbinin mekanik hareketi elektrik enerjisine dönüştürülür.', 'Elektrik eşdeğeri sabit verim varsayımıyla hesaplanır; şebeke yükü hesaplanmaz.'],
    condenser: ['Kondenser', 'Türbin çıkışındaki buhar yoğunlaşır ve besleme suyu ikincil devreye döner.', 'Yoğunlaşma ve soğutma akışı görseldir; debi veya ısı değiştirici performansı hesaplanmaz.'],
};

export function mountEnergyConversion(root) {
    const power = root.querySelector('#energy-power');
    const hours = root.querySelector('#energy-hours');
    const efficiency = root.querySelector('#energy-efficiency');
    const modeInputs = root.querySelectorAll('input[name="energy-mode"]');
    const settings = root.querySelector('#energy-neutronic-settings');
    const sensitivity = root.querySelector('#energy-sensitivity');
    const sensitivityValue = root.querySelector('#energy-sensitivity-value');
    const referenceText = root.querySelector('#energy-reference');
    const referenceScenario = root.querySelector('#energy-reference-scenario');
    const setReference = root.querySelector('#energy-set-reference');
    const clearReference = root.querySelector('#energy-clear-reference');
    const modeStatus = root.querySelector('#energy-neutronic-status');
    const modeValues = root.querySelector('#energy-neutronic-values');
    const resultMode = root.querySelector('#energy-result-mode');
    const rhoDelta = root.querySelector('#energy-rho-delta');
    const powerFactorValue = root.querySelector('#energy-power-factor');
    const fieldStatus = root.querySelector('#energy-field-status');
    const fieldMetrics = root.querySelector('#energy-field-metrics');
    const axialChart = root.querySelector('#energy-axial-chart');
    let activePrediction = null;
    let reference = null;
    let referenceNumber = 0;
    const currentMode = () => [...modeInputs].find(item => item.checked)?.value || 'fixed';
    const outputs = Object.fromEntries(['power', 'hours', 'efficiency', 'thermal-mw', 'thermal-mwh', 'electric-mwh', 'remaining-mwh']
        .map(key => [key, root.querySelector(`[data-energy="${key}"]`)]));
    const format = value => new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 2, minimumFractionDigits: 2 }).format(value);
    const render = () => {
        const initial = calculateAssemblyEnergy(Number(power.value), Number(hours.value), Number(efficiency.value));
        const neutronic = currentMode() === 'neutronic';
        settings.hidden = !neutronic;
        root.classList.toggle('energy-neutronic-mode', neutronic);
        sensitivityValue.textContent = sensitivity.value;
        let result = initial;
        let responseActive = false;
        if (neutronic) {
            modeValues.hidden = true;
            rhoDelta.textContent = '';
            powerFactorValue.textContent = '';
            if (!reference) modeStatus.textContent = 'Referans senaryo gerekli. Geçerli tahmini referans olarak sabitleyin.';
            else if (!activePrediction) modeStatus.textContent = 'Güncel MCAI tahmini gerekli. Girdiler değiştiyse yeniden Tahmin Et düğmesini kullanın.';
            else {
                try {
                    result = educationalResponse(reference, activePrediction, Number(sensitivity.value), Number(power.value), Number(hours.value), Number(efficiency.value));
                    responseActive = true;
                    modeStatus.textContent = 'Kalibre edilmemiş eğitimsel reaktivite–güç tepkisi; gerçek reaktör veya OpenMC güç hesabı değil.';
                    rhoDelta.textContent = `Δρ: ${result.deltaRho.toExponential(3)}`;
                    powerFactorValue.textContent = `Temsili güç çarpanı: ${result.powerFactor.toFixed(2)}×`;
                    modeValues.hidden = false;
                } catch (error) { modeStatus.textContent = error.message; }
            }
        }
        resultMode.textContent = responseActive ? 'Nötronik Etki · eğitimsel güç tepkisi' : 'Sabit güç varsayımı';
        root.classList.toggle('energy-response-active', responseActive);
        outputs.power.textContent = `${power.value}%`;
        outputs.hours.textContent = `${hours.value} saat`;
        outputs.efficiency.textContent = `%${efficiency.value}`;
        outputs['thermal-mw'].textContent = `${format(result.thermalMWt)} MWt`;
        outputs['thermal-mwh'].textContent = `${format(result.thermalMWh)} MWh termal`;
        outputs['electric-mwh'].textContent = `${format(result.electricMWhEquivalent)} MWh elektrik eşdeğeri`;
        outputs['remaining-mwh'].textContent = `${format(result.remainingMWh)} MWh termal`;
        const visualPercent = Math.min(100, result.thermalMWt / (3411 / 193) * 100);
        root.style.setProperty('--energy-duration', `${(4 - visualPercent / 100 * 2.7).toFixed(2)}s`);
        root.classList.toggle('energy-idle', result.thermalMWt === 0);
    };
    for (const input of [power, hours, efficiency]) input.addEventListener('input', render);
    for (const input of modeInputs) input.addEventListener('change', render);
    sensitivity.addEventListener('input', render);
    setReference.addEventListener('click', () => {
        if (!activePrediction || !Number.isFinite(activePrediction.keff) || activePrediction.keff <= 0) return;
        reference = { keff: activePrediction.keff, package_version: activePrediction.package_version,
            scenario: activePrediction.scenario ? { ...activePrediction.scenario } : null, number: ++referenceNumber };
        referenceText.textContent = `Referans #${reference.number} · k-effective ${reference.keff.toFixed(7)} · Model v${reference.package_version} · ρ ${reactivity(reference.keff).toExponential(3)}`;
        referenceScenario.textContent = reference.scenario ? `Sabitlenen girdiler: ${Object.entries(reference.scenario).map(([key, value]) => `${key}: ${value}`).join(' · ')}` : 'Referans aktif tahminden sabitlendi.';
        clearReference.disabled = false;
        render();
    });
    clearReference.addEventListener('click', () => {
        reference = null;
        referenceText.textContent = 'Referans seçilmedi.';
        referenceScenario.textContent = '';
        clearReference.disabled = true;
        render();
    });
    const toggle = root.querySelector('#energy-animation-toggle');
    let paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function setPaused(value) {
        paused = value;
        root.classList.toggle('energy-paused', paused);
        toggle.textContent = paused ? 'Animasyonu başlat' : 'Animasyonu durdur';
        toggle.setAttribute('aria-pressed', String(paused));
    }
    toggle.addEventListener('click', () => setPaused(!paused));
    root.querySelector('#energy-reset').addEventListener('click', () => {
        power.value = '50'; hours.value = '8'; efficiency.value = '33';
        setPaused(window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        render();
    });
    const detail = root.querySelector('#energy-component-detail');
    for (const button of root.querySelectorAll('[data-component]')) {
        const activate = () => {
            const [name, role, boundary] = componentInfo[button.dataset.component];
            detail.replaceChildren();
            const title = document.createElement('strong'); title.textContent = name;
            const description = document.createElement('p'); description.className = 'mb-1 mt-2'; description.textContent = role;
            const limit = document.createElement('p'); limit.className = 'small text-body-secondary mb-0'; limit.textContent = boundary;
            detail.append(title, description, limit);
            detail.classList.add('is-selected');
            root.querySelectorAll('[data-component]').forEach(item => item.classList.toggle('selected', item === button));
        };
        button.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); activate(); }
        });
        button.addEventListener('click', activate);
    }
    const prediction = root.querySelector('#energy-mcai-prediction');
    setPaused(paused);
    render();
    return {
        setPrediction(payload, scenario = null) {
            prediction.replaceChildren();
            activePrediction = payload ? { ...payload, scenario } : null;
            setReference.disabled = !payload || !Number.isFinite(payload.keff) || payload.keff <= 0 || !payload.package_version;
            fieldStatus.textContent = 'Aktif tahmin bekleniyor.';
            fieldMetrics.hidden = true;
            axialChart.hidden = true;
            axialChart.replaceChildren();
            if (!payload) { prediction.textContent = 'Henüz MCAI tahmini yapılmadı.'; render(); return; }
            const line = document.createElement('span');
            line.textContent = `k-effective: ${Number.isFinite(payload.keff) ? payload.keff.toFixed(7) : 'geçersiz'} · Model v${payload.package_version} · ${payload.raw_normalized_kappa_fission_zyx ? 'Ham 20×17×17 alan mevcut' : 'Ham alan eksik'} · ${payload.negative_voxel_count ?? '—'} negatif voxel`;
            prediction.append(line);
            try {
                const summary = analyzeRawField(payload);
                if (!summary) fieldStatus.textContent = 'Ham 3B alan sağlanmadı; katman özeti gösterilemiyor.';
                else {
                    fieldStatus.textContent = '20 eksenel katmanın işaretli ham voxel toplamları';
                    fieldMetrics.textContent = `En yüksek pozitif ham değer: ${summary.peakPositive === null ? 'Yok' : summary.peakPositive.toExponential(4)} · En yoğun katman: z=${summary.peakLayer} (işaretli toplam) · Negatif voxel: ${summary.negativeCount}${summary.negativeCount !== payload.negative_voxel_count ? ' (API sayısıyla uyuşmuyor)' : ''}`;
                    fieldMetrics.hidden = false;
                    const maxAbs = Math.max(...summary.axialSums.map(Math.abs), Number.EPSILON);
                    for (const [z, value] of summary.axialSums.entries()) {
                        const bar = document.createElement('div');
                        bar.className = 'energy-axial-bar';
                        bar.title = `z=${z} · işaretli ham toplam: ${value.toExponential(5)}`;
                        const fill = document.createElement('span');
                        fill.className = value < 0 ? 'energy-axial-negative' : 'energy-axial-positive';
                        fill.style.height = `${Math.max(2, Math.abs(value) / maxAbs * 100)}%`;
                        bar.append(fill);
                        axialChart.append(bar);
                    }
                    axialChart.hidden = false;
                }
            } catch (error) { fieldStatus.textContent = `Ham alan özeti kullanılamıyor: ${error.message}`; }
            render();
        },
        get paused() { return paused; },
    };
}
