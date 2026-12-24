import { createSyntheticField, createRawPredictionField, applyFieldToViews } from './field.js';
import { mountParameters } from './parameters.js';
import { mountPrediction } from './prediction.js';
import { mountVolume } from './volume.js';
import { mountSlice } from './slice.js';
import { createGeometryLayout, setGroupInsertion } from './geometry-data.js';
import { mountThreeGeometry } from './geometry-three.js';
import { mountEnergyConversion } from './energy-conversion.js';
import { mountStudioFullscreen } from './studio-fullscreen.js';
import { mountKineticsPanel } from './kinetics-panel.js';

const root = document.getElementById('simulation-lab');
if (root) {
    const demoField = createSyntheticField();
    let rawField = null;
    let activeField = demoField;
    const sourceSelect = document.getElementById('lab-field-source');
    const researchBounds = root.dataset.researchBounds ? JSON.parse(root.dataset.researchBounds) : null;
    const parameterSliders = mountParameters(document.getElementById('lab-parameters'), document.getElementById('lab-form'), document.getElementById('lab-form-status'), researchBounds);
    const geometryParameters = () => ({
        pinPitch: Number(parameterSliders.get('pin_pitch_cm').value),
        pelletDiameter: Number(parameterSliders.get('pellet_diameter_cm').value),
    });
    const layout = createGeometryLayout();
    const volumeCanvas = document.getElementById('lab-volume-canvas');
    const threeContainer = document.getElementById('lab-three-geometry');
    const selected3d = document.getElementById('lab-selected-3d');
    const volume = mountVolume(volumeCanvas, activeField, selected3d, layout.types);
    const studio = document.getElementById('lab-studio');
    let activeView = 'geometry';
    const studioFullscreen = mountStudioFullscreen(studio, [document.getElementById('lab-fullscreen'), document.getElementById('energy-fullscreen')], {
        isConversion: () => activeView === 'conversion',
    });
    let threeGeometry = null;
    const conversion = mountEnergyConversion(document.getElementById('lab-studio'));
    const kinetics = mountKineticsPanel(document.getElementById('lab-kinetics'));
    const particleShow = document.getElementById('lab-show-particles');
    const fissionShow = document.getElementById('lab-show-fission');
    const particlePause = document.getElementById('lab-particles-pause');
    const particleSpeed = document.getElementById('lab-particle-speed');
    const particleDensity = document.getElementById('lab-particle-density');
    let particlesPaused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function updatePauseLabel() {
        particlePause.textContent = particlesPaused ? 'Animasyonu başlat' : 'Animasyonu durdur';
        particlePause.setAttribute('aria-pressed', String(particlesPaused));
    }
    updatePauseLabel();
    function showRenderer() {
        const conversionActive = activeView === 'conversion';
        const useThree = threeGeometry !== null && !conversionActive;
        threeContainer.hidden = !useThree;
        volumeCanvas.hidden = useThree || conversionActive;
        if (!conversionActive) threeGeometry?.setView(activeView);
        threeGeometry?.setVisible(useThree);
        document.getElementById('lab-volume').hidden = conversionActive;
        document.getElementById('lab-energy-conversion').hidden = !conversionActive;
        document.getElementById('lab-energy-panel').hidden = !conversionActive;
        document.getElementById('lab-scene-controls').hidden = conversionActive;
        document.getElementById('lab-field-source-controls').hidden = conversionActive;
        document.getElementById('lab-raw-field-warning').hidden = conversionActive || sourceSelect.value !== 'raw';
        document.getElementById('lab-reset-view').hidden = conversionActive;
        document.getElementById('lab-studio').classList.toggle('conversion-active', conversionActive);
    }
    mountThreeGeometry(threeContainer, layout, selected3d).then(scene => {
        threeGeometry = scene;
        scene.setField(activeField);
        scene.showFuelField(document.getElementById('lab-show-fuel-field').checked);
        scene.setLayer(Number(document.getElementById('lab-layer').value));
        scene.setThreshold(Number(document.getElementById('lab-threshold').value) / 100);
        scene.setMode(document.getElementById('lab-voxels').value);
        scene.showParticles(particleShow.checked);
        scene.setFissionEnabled(fissionShow.checked);
        scene.pauseParticles(particlesPaused);
        scene.setParticleSpeed(Number(particleSpeed.value));
        scene.setParticleDensity(Number(particleDensity.value));
        scene.setGeometry(geometryParameters());
        for (const [id, method] of [['lab-show-cladding', 'showCladding'], ['lab-show-pellet', 'showPellet'], ['lab-show-guides', 'showGuides'], ['lab-show-rods', 'showRods'], ['lab-cladding-translucent', 'setCladdingTranslucent']]) {
            scene[method](document.getElementById(id).checked);
        }
        document.getElementById('lab-geometry-renderer-status').textContent = 'Three.js · BEAVRS referans yerleşimi';
        showRenderer();
    }).catch(error => {
        console.error('Reactor Studio Three.js yükleme/çizim hatası:', error);
        threeContainer.replaceChildren();
        for (const control of [particleShow, fissionShow, particlePause, particleSpeed, particleDensity]) control.disabled = true;
        document.getElementById('lab-geometry-renderer-status').textContent = `Three.js yüklenemedi: ${error.message || 'bilinmeyen hata'} · Canvas görünümü etkin`;
        document.getElementById('lab-view-description').textContent = `Three.js kullanılamıyor (${error.message || 'yükleme hatası'}). Canvas alanı gösteriliyor.`;
        showRenderer();
    });
    particleShow.addEventListener('change', () => threeGeometry?.showParticles(particleShow.checked));
    document.getElementById('lab-show-fuel-field').addEventListener('change', event => threeGeometry?.showFuelField(event.target.checked));
    fissionShow.addEventListener('change', () => threeGeometry?.setFissionEnabled(fissionShow.checked));
    for (const [id, method, fallback] of [
        ['lab-show-cladding', 'showCladding', 'showFuel'],
        ['lab-show-pellet', 'showPellet', null],
        ['lab-show-guides', 'showGuides', 'showGuides'],
        ['lab-show-rods', 'showRods', 'showRods'],
        ['lab-cladding-translucent', 'setCladdingTranslucent', null],
    ]) document.getElementById(id).addEventListener('change', event => {
        threeGeometry?.[method](event.target.checked);
        if (fallback) volume[fallback](event.target.checked);
    });
    particlePause.addEventListener('click', () => {
        particlesPaused = !particlesPaused;
        threeGeometry?.pauseParticles(particlesPaused);
        updatePauseLabel();
    });
    particleSpeed.addEventListener('input', () => {
        document.getElementById('lab-particle-speed-value').value = `${particleSpeed.value}×`;
        threeGeometry?.setParticleSpeed(Number(particleSpeed.value));
    });
    particleDensity.addEventListener('change', () => threeGeometry?.setParticleDensity(Number(particleDensity.value)));
    for (const key of ['pin_pitch_cm', 'pellet_diameter_cm']) {
        parameterSliders.get(key).addEventListener('input', () => threeGeometry?.setGeometry(geometryParameters()));
    }
    const slice = mountSlice(document.getElementById('lab-slice-canvas'), activeField, document.getElementById('lab-selected-2d'));
    const insertion = document.getElementById('lab-insertion');
    const rawOption = sourceSelect.querySelector('[value="raw"]');
    let prediction;
    function updateScale() {
        const raw = activeField.source === 'raw-ml-prediction';
        document.getElementById('lab-energy-scale').hidden = activeView !== 'energy' && !raw;
        document.getElementById('lab-show-fuel-field').disabled = !raw;
        document.getElementById('lab-color-scale').classList.toggle('lab-color-scale-raw', raw);
        document.getElementById('lab-scale-min').textContent = raw ? activeField.minimum.toExponential(3) : '0';
        document.getElementById('lab-scale-zero').textContent = raw ? '0 (nötr)' : 'DEMO göreli renk';
        document.getElementById('lab-scale-max').textContent = raw ? activeField.maximum.toExponential(3) : '1';
        document.getElementById('lab-scale-caption').textContent = raw
            ? 'Araştırma modeli ham kappa-fission çıktısı. Mavi negatif, açık renk sıfır, turuncu pozitif; her tahmin kendi uçlarına göre renklendirilir. Senaryoların renkleri doğrudan karşılaştırılamaz.'
            : 'Sentetik DEMO normalize kappa-fission. Nötron akısı değildir.';
        document.getElementById('lab-slice-source').textContent = raw
            ? 'Veri kaynağı: araştırma modeli ham tahmini [z,y,x].'
            : 'Veri kaynağı: sentetik DEMO.';
        document.getElementById('lab-raw-field-warning').hidden = !raw || activeView === 'conversion';
        document.querySelector('label[for="lab-view-energy"]').textContent = raw ? 'Ham ML alanı' : 'Enerji dağılımı · DEMO';
        document.getElementById('lab-slice-canvas').closest('.card').querySelector('.card-header p').textContent = raw
            ? 'Aynı ham [z,y,x] model dizisinden oluşturulur'
            : 'Aynı sentetik 3B veri dizisinden oluşturulur';
        if (activeView === 'conversion') return;
        document.getElementById('lab-view-description').textContent = activeView === 'energy'
            ? (raw ? '20×17×17 [z,y,x] · araştırma modeli ham çıktısı' : '20×17×17 [z,y,x] · sentetik DEMO normalize kappa-fission')
            : (raw ? 'Reaktör geometrisi üzerinde ham model alanının yakıt konumlarında görsel kodlaması' : '17×17 BEAVRS referans yerleşimi · 264 yakıt, 24 kılavuz, 1 enstrümantasyon');
    }
    function selectField() {
        activeField = sourceSelect.value === 'raw' && rawField ? rawField : demoField;
        applyFieldToViews(activeField, { volume, slice, scene: threeGeometry });
        prediction?.setFieldSource(activeField.source);
        updateScale();
        showRenderer();
    }
    sourceSelect.addEventListener('change', selectField);
    prediction = mountPrediction(root, parameterSliders, insertion, {
        onInvalidated() {
            conversion.setPrediction(null);
            rawField = null;
            rawOption.disabled = true;
            rawOption.textContent = 'GERÇEK MODEL HAM TAHMİNİ (tahmin bekleniyor)';
            sourceSelect.value = 'demo';
            selectField();
        },
        onPrediction(payload, scenario) {
            conversion.setPrediction(payload, scenario);
            rawField = createRawPredictionField(payload);
            rawOption.disabled = false;
            rawOption.textContent = 'GERÇEK MODEL HAM TAHMİNİ';
            sourceSelect.value = 'raw';
            selectField();
            if (activeView !== 'conversion') {
                document.getElementById('lab-view-geometry').checked = true;
                document.getElementById('lab-view-geometry').dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    });
    function updateInsertion(percent) {
        setGroupInsertion(layout, 'control-bank', percent);
        insertion.value = String(percent);
        document.getElementById('lab-insertion-value').value = `${percent}%`;
        volume.setInsertion(percent);
    }
    insertion.addEventListener('input', () => updateInsertion(Number(insertion.value)));
    for (const radio of document.querySelectorAll('input[name="lab-view"]')) {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            kinetics.pause();
            if (activeView !== radio.value && studioFullscreen.expanded) void studioFullscreen.close();
            const energy = radio.value === 'energy';
            const scada = radio.value === 'conversion';
            activeView = radio.value;
            if (!scada) volume.setView(radio.value);
            showRenderer();
            document.getElementById('lab-geometry-controls').hidden = energy || scada;
            document.getElementById('lab-energy-controls').hidden = !energy;
            document.querySelector('.lab-control-drawer').hidden = energy || scada;
            document.querySelector('.lab-energy-drawer').hidden = !energy;
            document.getElementById('lab-energy-scale').hidden = scada || (!energy && activeField.source !== 'raw-ml-prediction');
            document.getElementById('lab-geometry-legend').hidden = energy || scada;
            document.querySelector('.lab-scene-badge').hidden = energy || scada;
            queueMicrotask(updateScale);
            document.getElementById('lab-view-description').textContent = scada
                ? 'İki ayrı soğutma devresi · varsayımsal demet enerji dönüşümü'
                : energy ? '20×17×17 [z, y, x] · normalize kappa-fission · sentetik DEMO'
                    : '17×17 BEAVRS referans yerleşimi · 264 yakıt, 24 kılavuz, 1 enstrümantasyon';
        });
    }
    const layer = document.getElementById('lab-layer');
    layer.addEventListener('input', () => {
        const value = Number(layer.value);
        document.getElementById('lab-layer-label').textContent = value === 20 ? 'Tümü' : `z = ${value}`;
        volume.setLayer(value);
        threeGeometry?.setLayer(value);
    });
    const threshold = document.getElementById('lab-threshold');
    threshold.addEventListener('input', () => {
        document.getElementById('lab-threshold-label').textContent = `${threshold.value}%`;
        volume.setThreshold(Number(threshold.value) / 100);
        threeGeometry?.setThreshold(Number(threshold.value) / 100);
    });
    document.getElementById('lab-voxels').addEventListener('change', event => { volume.setMode(event.target.value); threeGeometry?.setMode(event.target.value); });
    document.getElementById('lab-reset-view').addEventListener('click', () => { volume.reset(); threeGeometry?.resetCamera(); });
    const plane = document.getElementById('lab-plane');
    const sliceInput = document.getElementById('lab-slice');
    function updateSlice() {
        sliceInput.max = String(slice.maxIndex());
        sliceInput.value = String(Math.min(Number(sliceInput.value), slice.maxIndex()));
        slice.setIndex(Number(sliceInput.value));
        document.getElementById('lab-slice-label').textContent = `${slice.axis()} = ${sliceInput.value}`;
    }
    plane.addEventListener('change', () => { slice.setPlane(plane.value); updateSlice(); });
    sliceInput.addEventListener('input', updateSlice);
    updateScale();
}
