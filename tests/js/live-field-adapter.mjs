import assert from 'node:assert/strict';
import { applyFieldToViews, createRawPredictionField, valueAt } from '../../public/js/mcai-lab/field.js';
import { createEnergyDistributionLayer } from '../../public/js/mcai-lab/energy-three.js';
import { sliceCoordinate } from '../../public/js/mcai-lab/slice.js';

// The sample is the recorded first scenario from inference-package/README.md.
const scenario = {
    u235_enrichment_wt_percent: 1.6, fuel_temperature_K: 566.483,
    moderator_temperature_K: 566.483, coolant_pressure_MPa: 15.51320325,
    elemental_boron_ppm: 975, pin_pitch_cm: 1.25984,
    pellet_radius_cm: 0.39218, insertion_percent: 50,
};
const response = await fetch('http://127.0.0.1:8001/api/v1/predict', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ scenario }),
});
assert.equal(response.status, 200);
const payload = await response.json();
const start = performance.now();
const field = createRawPredictionField(payload);
const adaptMs = performance.now() - start;
// Exercise the actual Reactor Studio energy layer with a minimal GPU stand-in.
const THREE = {
    BoxGeometry: class { dispose() {} },
    MeshBasicMaterial: class { constructor(options) { Object.assign(this, options); } dispose() {} },
    Object3D: class { constructor() { this.position = { set: (...point) => { this.matrix = point; } }; } updateMatrix() {} },
    Color: class { setStyle(value) { this.value = value; return this; } },
    InstancedMesh: class {
        constructor() { this.instanceMatrix = { setUsage() {} }; this.instanceColor = {}; this.points = []; }
        setMatrixAt(i, matrix) { this.points[i] = [...matrix]; }
        setColorAt() {}
        computeBoundingSphere() {}
    },
    DynamicDrawUsage: 1,
};
const threeScene = { children: [], add(object) { this.children.push(object); }, remove(object) { this.children.splice(this.children.indexOf(object), 1); } };
const energy = createEnergyDistributionLayer(THREE, threeScene);
const volume = { setField(next) { this.field = next; } };
const slice = { setField(next) { this.field = next; } };
applyFieldToViews(field, { volume, slice, scene: { setField: next => energy.setField(next) } });
assert.equal(threeScene.children.length, 1);
assert.equal(energy.mesh.count, 5780);
assert.strictEqual(volume.field, slice.field);
assert.strictEqual(energy.field, slice.field);
assert.equal(energy.inspect(0).value, payload.raw_normalized_kappa_fission_zyx[0][0][0]);
for (const [plane, index, column, row] of [['xy', 10, 4, 8], ['xz', 8, 4, 10], ['yz', 4, 8, 10]]) {
    const [z, y, x] = sliceCoordinate(plane, index, column, row);
    assert.equal(valueAt(field, z, y, x), payload.raw_normalized_kappa_fission_zyx[z][y][x]);
    const instanceId = z * 289 + y * 17 + x;
    assert.deepEqual(energy.inspect(instanceId), { z, y, x, value: valueAt(slice.field, z, y, x) });
    assert.deepEqual(energy.mesh.points[instanceId], [x - 8, z - 9.5, y - 8]);
}
console.log(JSON.stringify({ keff: payload.keff, shape: field.shape, minimum: field.minimum,
    maximum: field.maximum, negative_voxels: field.negativeCount, status: payload.status,
    adapter_ms: adaptMs, field_bytes: field.values.byteLength, three_scene_voxels: energy.mesh.count }));
energy.dispose();
