import test from 'node:test';
import assert from 'node:assert/strict';
import { createRawPredictionField, createSyntheticField, fieldColor, valueAt } from '../../public/js/mcai-lab/field.js';
import { sliceCoordinate } from '../../public/js/mcai-lab/slice.js';

test('raw signed values retain double precision and z-y-x indexing in every slice', () => {
    const values = Array.from({ length: 20 }, (_, z) =>
        Array.from({ length: 17 }, (_, y) =>
            Array.from({ length: 17 }, (_, x) => (z * 289 + y * 17 + x - 3000) / 1e9)));
    const payload = { status: 'PROVISIONAL_EXPLORATORY', field_shape_zyx: [20, 17, 17],
        raw_normalized_kappa_fission_zyx: values, negative_voxel_count: 3000 };
    const field = createRawPredictionField(payload);
    assert.equal(field.values.length, 5780);
    assert.equal(field.negativeCount, 3000);
    for (const [plane, index, column, row] of [['xy', 7, 3, 5], ['xz', 5, 3, 7], ['yz', 3, 5, 7]]) {
        const [z, y, x] = sliceCoordinate(plane, index, column, row);
        assert.equal(valueAt(field, z, y, x), values[z][y][x]);
    }
    assert.equal(fieldColor(field, 0), 'rgb(168,180,196)');
    assert.notEqual(fieldColor(field, -1e-6), fieldColor(field, 1e-6));
    assert.equal(payload.raw_normalized_kappa_fission_zyx[0][0][0], -3e-6);
});

test('malformed shape, count, nonfinite values and demo negatives fail', () => {
    const demo = createSyntheticField();
    assert.equal(demo.source, 'synthetic-demo');
    const body = { status: 'PROVISIONAL_EXPLORATORY', field_shape_zyx: [20, 17, 17],
        raw_normalized_kappa_fission_zyx: Array.from({ length: 20 }, () =>
            Array.from({ length: 17 }, () => Array(17).fill(0))), negative_voxel_count: 0 };
    assert.throws(() => createRawPredictionField({ ...body, field_shape_zyx: [17, 17, 20] }));
    assert.throws(() => createRawPredictionField({ ...body, negative_voxel_count: 1 }));
    body.raw_normalized_kappa_fission_zyx[1][2][3] = Infinity;
    assert.throws(() => createRawPredictionField(body));
});
