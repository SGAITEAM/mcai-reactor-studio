import { solvePointKinetics, KINETICS_ASSUMPTIONS, KINETICS_SCENARIOS } from './point-kinetics.js';
import { KINETICS_CHARTS, chartPoints, drawKineticsChart } from './kinetics-charts.js';

export function createKineticsPlayback({ onFrame, requestFrame = requestAnimationFrame, cancelFrame = cancelAnimationFrame } = {}) {
    let frame = null, running = false, seconds = 0, previous = null, speed = 1;
    const duration = KINETICS_ASSUMPTIONS.durationSeconds;
    function tick(now) {
        if (!running) return;
        if (previous !== null) seconds = Math.min(duration, seconds + Math.max(0, (now - previous) / 1000) * speed);
        previous = now;
        onFrame(seconds);
        if (seconds >= duration) { running = false; frame = null; return; }
        frame = requestFrame(tick);
    }
    return {
        start() { if (running) return; if (seconds >= duration) seconds = 0; running = true; previous = null; frame = requestFrame(tick); },
        pause() { running = false; previous = null; if (frame !== null) cancelFrame(frame); frame = null; },
        reset() { this.pause(); seconds = 0; onFrame(seconds); },
        setSpeed(value) { if (!Number.isFinite(value) || value <= 0 || value > 20) throw new RangeError('Görsel oynatma hızı geçersiz.'); speed = value; },
        get seconds() { return seconds; }, get running() { return running; },
    };
}

export function mountKineticsPanel(root, { documentRef = document, windowRef = window } = {}) {
    const details = root.querySelector('details');
    const preset = root.querySelector('#kinetics-preset');
    const speed = root.querySelector('#kinetics-speed');
    const start = root.querySelector('#kinetics-start');
    const pause = root.querySelector('#kinetics-pause');
    const reset = root.querySelector('#kinetics-reset');
    const status = root.querySelector('#kinetics-status');
    const cards = KINETICS_CHARTS.map(([key, , color]) => ({ key, color,
        canvas: root.querySelector(`[data-kinetics-chart="${key}"]`), value: root.querySelector(`[data-kinetics-value="${key}"]`) }));
    let samples = solvePointKinetics({ reactivity: KINETICS_SCENARIOS.critical.reactivity });
    function display(seconds) {
        const index = Math.min(samples.length - 1, Math.floor(seconds / KINETICS_ASSUMPTIONS.defaultStepSeconds));
        const sample = samples[index];
        root.querySelector('#kinetics-clock').textContent = `${seconds.toFixed(1)} / ${KINETICS_ASSUMPTIONS.durationSeconds} s`;
        for (const { key, color, canvas, value } of cards) {
            const points = chartPoints(samples, key, seconds);
            drawKineticsChart(canvas, points, key, color, KINETICS_ASSUMPTIONS.durationSeconds);
            value.textContent = key === 'reactivity' ? `${(sample.reactivity * 1e5).toFixed(0)} pcm` : sample[key].toFixed(4);
        }
    }
    const player = createKineticsPlayback({ onFrame: display });
    player.setSpeed(Number(speed.value));
    function pausePlayback() { player.pause(); status.textContent = 'Eğitimsel kinetik duraklatıldı.'; }
    start.addEventListener('click', () => {
        if (!details.open) details.open = true;
        player.start(); status.textContent = 'Eğitimsel kinetik oynatılıyor; MCAI tahmininden bağımsız.';
    });
    pause.addEventListener('click', pausePlayback);
    reset.addEventListener('click', () => { player.reset(); status.textContent = 'Başlangıç koşullarına dönüldü.'; });
    preset.addEventListener('change', () => {
        player.pause();
        samples = solvePointKinetics({ reactivity: KINETICS_SCENARIOS[preset.value].reactivity });
        player.reset();
        status.textContent = `${KINETICS_SCENARIOS[preset.value].label} hazır. Başlat ile zaman eksenini oynatın.`;
    });
    speed.addEventListener('change', () => player.setSpeed(Number(speed.value)));
    details.addEventListener('toggle', () => { if (!details.open) pausePlayback(); else display(player.seconds); });
    const onVisibility = () => { if (documentRef.hidden) pausePlayback(); };
    const onResize = () => { if (details.open) display(player.seconds); };
    documentRef.addEventListener('visibilitychange', onVisibility);
    windowRef.addEventListener('resize', onResize);
    windowRef.addEventListener('pagehide', pausePlayback);
    if (details.open) display(0);
    return { pause: pausePlayback, dispose() { player.pause(); documentRef.removeEventListener('visibilitychange', onVisibility);
        windowRef.removeEventListener('resize', onResize); windowRef.removeEventListener('pagehide', pausePlayback); } };
}
