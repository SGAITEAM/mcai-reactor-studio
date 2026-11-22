// API-ready field contract: { shape: [20, 17, 17], values: number[5780], source }.
// Flat index uses z-major order: ((z * 17) + y) * 17 + x.
import { visualConfig } from './visual-config.js';
export const SHAPE = Object.freeze([20, 17, 17]);

export function fieldIndex(z, y, x, shape = SHAPE) {
    return (z * shape[1] + y) * shape[2] + x;
}

export function createField(values, source = 'external', fuelMask = null) {
    if (!Array.isArray(values) && !(values instanceof Float32Array) && !(values instanceof Float64Array)) {
        throw new TypeError('Alan sayısal bir dizi olmalıdır.');
    }
    const nested = Array.isArray(values) && Array.isArray(values[0]);
    if (nested && (values.length !== SHAPE[0] || values.some(layer =>
        !Array.isArray(layer) || layer.length !== SHAPE[1] || layer.some(row =>
            !Array.isArray(row) || row.length !== SHAPE[2])))) {
        throw new RangeError('Alan katmanları [20,17,17] düzeninde olmalıdır.');
    }
    const flat = nested ? values.flat(2) : values;
    const count = SHAPE.reduce((product, dimension) => product * dimension, 1);
    if (flat.length !== count || Array.from(flat).some(value => typeof value !== 'number' || !Number.isFinite(value) || (source === 'synthetic-demo' && value < 0))) {
        throw new RangeError('Alan 20×17×17 adet sonlu ve negatif olmayan değer içermelidir.');
    }
    if (fuelMask !== null && (fuelMask.length !== SHAPE[1] * SHAPE[2] ||
        Array.from(fuelMask).some(value => value !== 0 && value !== 1 && value !== false && value !== true))) {
        throw new RangeError('Yakıt maskesi 17×17 adet ikili değer içermelidir.');
    }
    const numbers = Float64Array.from(flat);
    const minimum = Math.min(...numbers), maximum = Math.max(...numbers);
    return { shape: SHAPE, values: numbers, source, fuelMask, minimum, maximum,
        negativeCount: numbers.reduce((count, value) => count + (value < 0 ? 1 : 0), 0) };
}

export function createRawPredictionField(payload) {
    if (payload?.status !== 'PROVISIONAL_EXPLORATORY' ||
        !Array.isArray(payload.field_shape_zyx) || payload.field_shape_zyx.join(',') !== SHAPE.join(',')) {
        throw new RangeError('Ham model alanı sözleşmesi geçersiz.');
    }
    const field = createField(payload.raw_normalized_kappa_fission_zyx, 'raw-ml-prediction');
    if (payload.negative_voxel_count !== undefined && payload.negative_voxel_count !== field.negativeCount) {
        throw new RangeError('Negatif voxel sayısı uyuşmuyor.');
    }
    return field;
}

export function createSyntheticField() {
    const values = [];
    for (let z = 0; z < SHAPE[0]; z++) {
        for (let y = 0; y < SHAPE[1]; y++) {
            for (let x = 0; x < SHAPE[2]; x++) {
                const radial = ((x - 8) ** 2 + (y - 8) ** 2) / 50;
                const axial = ((z - 9.5) / 9.5) ** 2;
                values.push(Math.exp(-radial) * Math.max(0.08, 1 - 0.7 * axial) * (1 + 0.12 * Math.sin(x * 0.8 + y * 0.4)));
            }
        }
    }
    const total = values.reduce((sum, value) => sum + value, 0);
    return createField(values.map(value => value / total), 'synthetic-demo');
}

export function valueAt(field, z, y, x) {
    return field.values[fieldIndex(z, y, x, field.shape)];
}

export function applyFieldToViews(field, { volume, slice, scene }) {
    volume.setField(field);
    slice.setField(field);
    scene?.setField(field);
}

export function colorFor(value, maximum) {
    const t = Math.max(0, Math.min(1, value / maximum));
    const stops = visualConfig.energy.map(hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16)));
    const scaled = t * (stops.length - 1);
    const start = Math.min(stops.length - 2, Math.floor(scaled));
    const blend = scaled - start;
    const rgb = stops[start].map((channel, index) => Math.round(channel + (stops[start + 1][index] - channel) * blend));
    return `rgb(${rgb.join(',')})`;
}

// Zero is the neutral reference; each signed half uses its own observed extreme.
export function fieldColor(field, value) {
    if (field.source !== 'raw-ml-prediction') return colorFor(value, field.maximum);
    const negative = value < 0;
    const t = negative ? Math.min(1, value / Math.min(field.minimum, -Number.MIN_VALUE))
        : Math.min(1, value / Math.max(field.maximum, Number.MIN_VALUE));
    const start = negative ? [37, 99, 180] : [168, 180, 196];
    const end = negative ? [168, 180, 196] : [224, 99, 56];
    const mix = negative ? 1 - t : t;
    return `rgb(${start.map((channel, i) => Math.round(channel + (end[i] - channel) * mix)).join(',')})`;
}
