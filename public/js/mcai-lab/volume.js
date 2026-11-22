import { fieldColor, valueAt } from './field.js';

export function mountVolume(canvas, field, selected, geometry = null) {
    if (geometry !== null && (geometry.length !== 289 || Array.from(geometry).some(type =>
        !['fuel', 'guide', 'instrument', 'control', 'unknown'].includes(type)))) {
        throw new RangeError('Geometri 17×17 konum türü içermelidir.');
    }
    const context = canvas.getContext('2d');
    const container = canvas.parentElement;
    let activeField = field;
    const state = { yaw: -0.72, pitch: 0.42, zoom: 1, panX: 0, panY: 0, layer: 20, threshold: 0, mode: 'all', view: 'geometry', showColumns: true, showRods: true, showGuides: true, showFuel: true, insertion: 0, currentInsertion: 0 };
    let projected = [];
    let frame = 0;

    function schedule() {
        if (!frame) frame = requestAnimationFrame(draw);
    }

    function project(x, y, z, scale, width, height) {
        const cy = Math.cos(state.yaw), sy = Math.sin(state.yaw);
        const cp = Math.cos(state.pitch), sp = Math.sin(state.pitch);
        const rx = x * cy - y * sy;
        const ry = x * sy + y * cy;
        return { px: width / 2 + rx * scale + state.panX, py: height / 2 + (ry * sp - z * cp) * scale + state.panY, depth: ry * cp + z * sp };
    }

    function drawAxis(width, height, scale, textColor) {
        const origin = project(-9, -9, -11, scale, width, height);
        const axes = [['X', 5, -9, -11, '#eb6556'], ['Y', -9, 5, -11, '#32a7aa'], ['Z', -9, -9, 7, '#7367f0']];
        context.font = '600 13px sans-serif';
        for (const [label, x, y, z, color] of axes) {
            const end = project(x, y, z, scale, width, height);
            context.beginPath(); context.moveTo(origin.px, origin.py); context.lineTo(end.px, end.py);
            context.strokeStyle = color; context.lineWidth = 2; context.stroke();
            context.fillStyle = textColor; context.fillText(label, end.px + 4, end.py);
        }
    }

    function drawGeometry(width, height, scale) {
        const colors = { fuel: '#d69556', guide: '#32a7aa', instrument: '#8993a5', control: '#765dc7', unknown: '#8993a5' };
        const rods = [];
        for (let y = 0; y < 17; y++) for (let x = 0; x < 17; x++) {
            const type = geometry?.[y * 17 + x] ?? 'unknown';
            if (!Object.hasOwn(colors, type)) continue;
            if (type === 'fuel' && !state.showFuel || type === 'guide' && !state.showGuides) continue;
            const top = project(x - 8, y - 8, 9.5, scale, width, height);
            const bottom = project(x - 8, y - 8, -9.5, scale, width, height);
            rods.push({ top, bottom, type, x, y });
        }
        rods.sort((a, b) => a.bottom.depth - b.bottom.depth);
        for (const rod of rods) {
            if (state.showColumns) {
                context.beginPath(); context.moveTo(rod.bottom.px, rod.bottom.py); context.lineTo(rod.top.px, rod.top.py);
                context.strokeStyle = colors[rod.type]; context.globalAlpha = 0.7;
                context.lineWidth = Math.max(2, scale * 0.48); context.stroke();
            }
            context.beginPath(); context.arc(rod.top.px, rod.top.py, Math.max(2, scale * 0.32), 0, Math.PI * 2);
            context.fillStyle = colors[rod.type]; context.globalAlpha = 1; context.fill();
        }
        if (state.showRods && geometry) {
            for (const [y, x] of geometry.entries()) {
                if (x !== 'guide') continue;
                const column = y % 17, row = Math.floor(y / 17);
                const visibleLength = 15.5 + 3.5 * state.currentInsertion / 100;
                const topZ = 25 - 14.7 * state.currentInsertion / 100;
                const bottomZ = topZ - visibleLength;
                const bottom = project(column - 8, row - 8, bottomZ, scale, width, height);
                const top = project(column - 8, row - 8, topZ, scale, width, height);
                context.beginPath(); context.moveTo(bottom.px, bottom.py); context.lineTo(top.px, top.py);
                context.lineWidth = Math.max(2, scale * 0.28); context.strokeStyle = colors.control; context.stroke();
            }
        }
        context.globalAlpha = 1;
        projected = rods.map(rod => ({ px: rod.top.px, py: rod.top.py, x: rod.x, y: rod.y, type: rod.type }));
    }

    function draw() {
        frame = 0;
        const width = container.clientWidth;
        const height = container.clientHeight;
        if (!width || !height) return;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        if (canvas.width !== Math.round(width * ratio) || canvas.height !== Math.round(height * ratio)) {
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
        }
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, height);
        const scale = Math.min(width / 38, height / 40) * state.zoom;
        if (state.view === 'geometry') {
            const delta = state.insertion - state.currentInsertion;
            if (Math.abs(delta) > 0.05) { state.currentInsertion += delta * 0.18; schedule(); }
            else state.currentInsertion = state.insertion;
            drawGeometry(width, height, scale);
            drawAxis(width, height, scale, getComputedStyle(container).color || '#666');
            return;
        }
        const points = [];
        const magnitude = Math.max(Math.abs(activeField.minimum), Math.abs(activeField.maximum)) || 1;
        for (let z = 0; z < activeField.shape[0]; z++) {
            if (state.layer !== 20 && z !== state.layer) continue;
            for (let y = 0; y < activeField.shape[1]; y++) {
                for (let x = 0; x < activeField.shape[2]; x++) {
                    if (activeField.fuelMask && !activeField.fuelMask[y * 17 + x]) continue;
                    if (state.mode === 'surface' && x > 0 && x < 16 && y > 0 && y < 16 && z > 0 && z < 19) continue;
                    const value = valueAt(activeField, z, y, x);
                    if (Math.abs(value) / magnitude < state.threshold) continue;
                    const position = project(x - 8, y - 8, z - 9.5, scale, width, height);
                    points.push({ x, y, z, value, ...position });
                }
            }
        }
        points.sort((a, b) => a.depth - b.depth);
        const size = Math.max(2, scale * (state.layer === 20 ? 0.78 : 0.95));
        for (const point of points) {
            context.globalAlpha = state.layer === 20 ? 0.38 : 0.86;
            context.fillStyle = fieldColor(activeField, point.value);
            context.fillRect(point.px - size / 2, point.py - size / 2, size, size);
        }
        context.globalAlpha = 1;
        projected = points;
        const foreground = getComputedStyle(container).color || '#666';
        drawAxis(width, height, scale, foreground);
    }

    let drag = null;
    canvas.addEventListener('contextmenu', event => event.preventDefault());
    canvas.addEventListener('pointerdown', event => {
        drag = { x: event.clientX, y: event.clientY, moved: false, pan: event.button === 2 || event.shiftKey };
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (!drag) return;
        const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
        if (Math.abs(dx) + Math.abs(dy) > 2) drag.moved = true;
        if (drag.pan) { state.panX += dx; state.panY += dy; }
        else { state.yaw += dx * 0.008; state.pitch = Math.max(-1.4, Math.min(1.4, state.pitch + dy * 0.008)); }
        drag.x = event.clientX; drag.y = event.clientY;
        schedule();
    });
    canvas.addEventListener('pointerup', event => {
        if (drag && !drag.moved && !drag.pan) {
            const bounds = canvas.getBoundingClientRect();
            const px = event.clientX - bounds.left, py = event.clientY - bounds.top;
            const point = [...projected].reverse().find(item => Math.abs(item.px - px) < 6 && Math.abs(item.py - py) < 6);
            if (point) selected.textContent = state.view === 'geometry'
                ? `x=${point.x}, y=${point.y} · ${point.type === 'unknown' ? 'konum türü doğrulanmadı' : point.type}`
                : `x=${point.x}, y=${point.y}, z=${point.z} · alan degeri ${point.value.toExponential(6)}`;
        }
        drag = null;
    });
    canvas.addEventListener('pointercancel', () => { drag = null; });
    canvas.addEventListener('wheel', event => {
        event.preventDefault();
        state.zoom = Math.max(0.45, Math.min(3.5, state.zoom * (event.deltaY > 0 ? 0.9 : 1.1)));
        schedule();
    }, { passive: false });
    new ResizeObserver(schedule).observe(container);
    new MutationObserver(schedule).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
    schedule();
    return {
        setField(value) { activeField = value; projected = []; selected.textContent = 'Konum seçilmedi'; schedule(); },
        setInsertion(value) { state.insertion = value; schedule(); },
        showRods(value) { state.showRods = value; schedule(); },
        showGuides(value) { state.showGuides = value; schedule(); },
        showFuel(value) { state.showFuel = value; schedule(); },
        setView(value) { state.view = value; selected.textContent = 'Konum seçilmedi'; schedule(); },
        setGeometryColumns(value) { state.showColumns = value; schedule(); },
        setLayer(value) { state.layer = value; schedule(); },
        setThreshold(value) { state.threshold = value; schedule(); },
        setMode(value) { state.mode = value; schedule(); },
        reset() { Object.assign(state, { yaw: -0.72, pitch: 0.42, zoom: 1, panX: 0, panY: 0 }); schedule(); },
    };
}
