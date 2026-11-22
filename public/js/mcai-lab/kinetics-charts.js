export const KINETICS_CHARTS = Object.freeze([
    ['normalizedPower', 'Normalize güç', '#e0a879'],
    ['reactivity', 'Reaktivite (pcm)', '#a5c5db'],
    ['normalizedNeutrons', 'Normalize nötron popülasyonu', '#77c4d3'],
    ['normalizedPrecursors', 'Normalize öncül yoğunluğu', '#a7b3ea'],
]);

// Return original solver points (with bounded display density), never fabricated values.
export function chartPoints(samples, key, visibleSeconds, maxPoints = 400) {
    if (!KINETICS_CHARTS.some(chart => chart[0] === key)) throw new RangeError('Bilinmeyen grafik ekseni.');
    const end = samples.findIndex(sample => sample.timeSeconds > visibleSeconds);
    const shown = samples.slice(0, end < 0 ? samples.length : end);
    if (shown.length <= maxPoints) return shown.map(sample => ({ timeSeconds: sample.timeSeconds, value: sample[key] }));
    const stride = Math.ceil((shown.length - 1) / (maxPoints - 1));
    const selected = [];
    for (let i = 0; i < shown.length - 1; i += stride) selected.push(shown[i]);
    selected.push(shown.at(-1));
    return selected.map(sample => ({ timeSeconds: sample.timeSeconds, value: sample[key] }));
}

export function drawKineticsChart(canvas, points, key, color, durationSeconds) {
    const ratio = Math.min(globalThis.devicePixelRatio || 1, 2);
    const width = Math.max(250, canvas.clientWidth || 400);
    const height = 160;
    const pixelWidth = Math.round(width * ratio), pixelHeight = Math.round(height * ratio);
    if (canvas.width !== pixelWidth) canvas.width = pixelWidth;
    if (canvas.height !== pixelHeight) canvas.height = pixelHeight;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, width, height);
    const left = 46, right = width - 12, top = 15, bottom = height - 26;
    const values = points.map(point => key === 'reactivity' ? point.value * 1e5 : point.value);
    const reference = key === 'reactivity' ? 0 : 1;
    const minimum = Math.min(reference, ...values), maximum = Math.max(reference, ...values);
    const padding = Math.max((maximum - minimum) * .15, key === 'reactivity' ? 1 : .02);
    const lo = minimum - padding, hi = maximum + padding;
    const y = value => bottom - (value - lo) / (hi - lo) * (bottom - top);
    ctx.strokeStyle = '#8b9eaf66'; ctx.lineWidth = 1;
    ctx.beginPath(); ctx.moveTo(left, y(reference)); ctx.lineTo(right, y(reference)); ctx.stroke();
    ctx.fillStyle = '#9daebd'; ctx.font = '11px system-ui';
    ctx.fillText(hi.toFixed(key === 'reactivity' ? 0 : 2), 3, top + 7);
    ctx.fillText(lo.toFixed(key === 'reactivity' ? 0 : 2), 3, bottom);
    ctx.fillText('0 s', left, height - 6);
    ctx.fillText(`${durationSeconds} s`, right - 28, height - 6);
    ctx.strokeStyle = color; ctx.lineWidth = 2;
    ctx.beginPath();
    for (let i = 0; i < points.length; i++) {
        const point = points[i];
        const px = left + point.timeSeconds / durationSeconds * (right - left);
        const py = y(values[i]);
        if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
    }
    ctx.stroke();
}
