import { fieldColor, valueAt } from './field.js';

export function sliceCoordinate(plane, index, column, row) {
    if (plane === 'xy') return [index, row, column];
    if (plane === 'xz') return [19 - row, index, column];
    if (plane === 'yz') return [19 - row, column, index];
    throw new RangeError('Bilinmeyen kesit düzlemi.');
}

export function mountSlice(canvas, field, selected) {
    const context = canvas.getContext('2d');
    let activeField = field;
    let plane = 'xy', index = 10;
    const dimensions = { xy: [17, 17, 20], xz: [17, 20, 17], yz: [17, 20, 17] };

    function coordinate(column, row) {
        return sliceCoordinate(plane, index, column, row);
    }

    function render() {
        const [columns, rows] = dimensions[plane];
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const width = canvas.clientWidth;
        if (!width) return;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(width * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, width);
        const size = Math.min(width / columns, width / rows);
        for (let row = 0; row < rows; row++) {
            for (let column = 0; column < columns; column++) {
                const [z, y, x] = coordinate(column, row);
                context.fillStyle = activeField.fuelMask && !activeField.fuelMask[y * 17 + x]
                    ? '#777b89' : fieldColor(activeField, valueAt(activeField, z, y, x));
                context.fillRect(column * size, row * size, size + 0.2, size + 0.2);
            }
        }
    }

    canvas.addEventListener('click', event => {
        const [columns, rows] = dimensions[plane];
        const bounds = canvas.getBoundingClientRect();
        const size = Math.min(bounds.width / columns, bounds.width / rows);
        const column = Math.floor((event.clientX - bounds.left) / size);
        const row = Math.floor((event.clientY - bounds.top) / size);
        if (column < 0 || column >= columns || row < 0 || row >= rows) return;
        const [z, y, x] = coordinate(column, row);
        selected.textContent = activeField.fuelMask && !activeField.fuelMask[y * 17 + x]
            ? `x=${x}, y=${y}, z=${z} · yakıt dışı konum`
            : `x=${x}, y=${y}, z=${z} · alan degeri ${valueAt(activeField, z, y, x).toExponential(6)}`;
    });
    new ResizeObserver(render).observe(canvas);
    return {
        setField(value) { activeField = value; selected.textContent = 'Bir hücre seçin.'; render(); },
        setPlane(value) { plane = value; index = Math.min(index, dimensions[plane][2] - 1); render(); },
        setIndex(value) { index = value; render(); },
        maxIndex() { return dimensions[plane][2] - 1; },
        axis() { return { xy: 'z', xz: 'y', yz: 'x' }[plane]; },
    };
}
