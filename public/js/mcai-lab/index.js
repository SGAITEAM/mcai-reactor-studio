import { createSyntheticField } from './field.js';
import { mountParameters } from './parameters.js';
import { mountVolume } from './volume.js';
import { mountSlice } from './slice.js';
import { createGeometryLayout, setGroupInsertion } from './geometry-data.js';
import { mountThreeGeometry } from './geometry-three.js';

const root = document.getElementById('simulation-lab');
if (root) {
    // One field instance is passed to both views. Replace this single call with
    // createField(apiPayload.values, 'openmc') when the API contract is agreed.
    const field = createSyntheticField();
    const parameterSliders = mountParameters(document.getElementById('lab-parameters'), document.getElementById('lab-form'), document.getElementById('lab-form-status'));
    const geometryParameters = () => ({
        pinPitch: Number(parameterSliders.get('pin_pitch').value),
        pelletDiameter: Number(parameterSliders.get('pellet_diameter').value),
    });
    const layout = createGeometryLayout();
    const volumeCanvas = document.getElementById('lab-volume-canvas');
    const threeContainer = document.getElementById('lab-three-geometry');
    const volume = mountVolume(volumeCanvas, field, document.getElementById('lab-selected-3d'), layout.types);
    const studio = document.getElementById('lab-studio');
    const fullscreen = document.getElementById('lab-fullscreen');
    fullscreen.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement === studio) await document.exitFullscreen();
            else await studio.requestFullscreen();
        } catch {
            fullscreen.title = 'Tam ekran bu tarayıcıda kullanılamıyor';
        }
    });
    document.addEventListener('fullscreenchange', () => {
        const active = document.fullscreenElement === studio;
        fullscreen.textContent = active ? 'Tam ekrandan çık' : 'Tam ekran';
        fullscreen.setAttribute('aria-pressed', String(active));
        window.dispatchEvent(new Event('resize'));
    });
    let threeGeometry = null;
    let activeView = 'geometry';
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
        const useThree = activeView === 'geometry' && threeGeometry !== null;
        threeContainer.hidden = !useThree;
        volumeCanvas.hidden = useThree;
        threeGeometry?.setVisible(useThree);
    }
    mountThreeGeometry(threeContainer, layout).then(scene => {
        threeGeometry = scene;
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
    }).catch(() => {
        threeContainer.replaceChildren();
        for (const control of [particleShow, fissionShow, particlePause, particleSpeed, particleDensity]) control.disabled = true;
        document.getElementById('lab-geometry-renderer-status').textContent = '3B kitaplığı yüklenemedi · Canvas görünümü etkin';
        showRenderer();
    });
    particleShow.addEventListener('change', () => threeGeometry?.showParticles(particleShow.checked));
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
    for (const key of ['pin_pitch', 'pellet_diameter']) {
        parameterSliders.get(key).addEventListener('input', () => threeGeometry?.setGeometry(geometryParameters()));
    }
    const slice = mountSlice(document.getElementById('lab-slice-canvas'), field, document.getElementById('lab-selected-2d'));
    const insertion = document.getElementById('lab-insertion');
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
            const energy = radio.value === 'energy';
            activeView = radio.value;
            volume.setView(radio.value);
            showRenderer();
            document.getElementById('lab-geometry-controls').hidden = energy;
            document.getElementById('lab-energy-controls').hidden = !energy;
            document.querySelector('.lab-control-drawer').hidden = energy;
            document.querySelector('.lab-energy-drawer').hidden = !energy;
            document.getElementById('lab-energy-scale').hidden = !energy;
            document.getElementById('lab-geometry-legend').hidden = energy;
            document.getElementById('lab-view-description').textContent = energy
                ? '20×17×17 [z, y, x] · normalize kappa-fission · sentetik DEMO'
                : '17×17 BEAVRS referans yerleşimi · 264 yakıt, 24 kılavuz, 1 enstrümantasyon';
        });
    }
    const layer = document.getElementById('lab-layer');
    layer.addEventListener('input', () => {
        const value = Number(layer.value);
        document.getElementById('lab-layer-label').textContent = value === 20 ? 'Tümü' : `z = ${value}`;
        volume.setLayer(value);
    });
    const threshold = document.getElementById('lab-threshold');
    threshold.addEventListener('input', () => {
        document.getElementById('lab-threshold-label').textContent = `${threshold.value}%`;
        volume.setThreshold(Number(threshold.value) / 100);
    });
    document.getElementById('lab-voxels').addEventListener('change', event => volume.setMode(event.target.value));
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
}
