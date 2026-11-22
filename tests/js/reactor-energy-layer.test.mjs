import test from 'node:test';
import assert from 'node:assert/strict';
import { applyFieldToViews, createRawPredictionField, createSyntheticField, fieldColor, valueAt } from '../../public/js/mcai-lab/field.js';
import { createEnergyDistributionLayer } from '../../public/js/mcai-lab/energy-three.js';
import { createFuelFieldOverlay } from '../../public/js/mcai-lab/fuel-field-overlay.js';
import { sliceCoordinate } from '../../public/js/mcai-lab/slice.js';

class BoxGeometry { dispose() {} }
class MeshBasicMaterial { constructor(options) { Object.assign(this, options); } dispose() {} }
class Object3D {
    constructor() { this.position = { set: (x, y, z) => { this.matrix = [x, y, z]; } }; }
    updateMatrix() {}
}
class Color { setStyle(value) { this.value = value; return this; } }
class InstancedMesh {
    constructor(geometry, material, capacity) {
        this.geometry = geometry;
        this.material = material;
        this.capacity = capacity;
        this.instanceMatrix = { setUsage() {} };
        this.instanceColor = {};
        this.matrices = [];
        this.colors = [];
    }
    setMatrixAt(i, matrix) { this.matrices[i] = [...matrix]; }
    setColorAt(i, color) { this.colors[i] = color.value; }
    computeBoundingSphere() {}
}
const THREE = { BoxGeometry, CylinderGeometry: BoxGeometry, MeshBasicMaterial, Object3D, Color, InstancedMesh, DynamicDrawUsage: 1, DoubleSide: 2 };

test('prediction payload reaches the existing Three scene and all 2D views without changing signed values', () => {
    const values = Array.from({ length: 20 }, (_, z) => Array.from({ length: 17 }, (_, y) =>
        Array.from({ length: 17 }, (_, x) => (z * 289 + y * 17 + x - 1000) / 1e7)));
    const payload = {
        status: 'PROVISIONAL_EXPLORATORY', field_shape_zyx: [20, 17, 17],
        raw_normalized_kappa_fission_zyx: values, negative_voxel_count: 1000,
    };
    const raw = createRawPredictionField(payload);
    const scene = { objects: [], add(object) { this.objects.push(object); }, remove(object) { this.objects.splice(this.objects.indexOf(object), 1); } };
    const energy = createEnergyDistributionLayer(THREE, scene);
    const views = { volume: { setField(field) { this.field = field; } },
        slice: { setField(field) { this.field = field; } },
        scene: { setField(field) { energy.setField(field); } } };
    const demo = createSyntheticField();
    applyFieldToViews(demo, views);
    assert.equal(scene.objects.length, 1);
    assert.equal(energy.mesh.count, 5780);
    applyFieldToViews(raw, views);
    assert.equal(scene.objects.length, 1, 'source change must not create another renderer or scene layer');
    assert.strictEqual(energy.field, views.volume.field);
    assert.strictEqual(energy.field, views.slice.field);
    assert.equal(energy.mesh.count, 5780);
    assert.equal(raw.negativeCount, 1000);
    assert.equal(energy.inspect(0).value, payload.raw_normalized_kappa_fission_zyx[0][0][0]);
    assert.deepEqual(energy.mesh.matrices[0], [-8, -9.5, -8]);
    assert.equal(energy.mesh.colors[0], fieldColor(raw, values[0][0][0]));
    for (const [plane, index, column, row] of [['xy', 7, 3, 5], ['xz', 5, 3, 7], ['yz', 3, 5, 7]]) {
        const [z, y, x] = sliceCoordinate(plane, index, column, row);
        const instanceId = z * 289 + y * 17 + x;
        assert.deepEqual(energy.inspect(instanceId), { z, y, x, value: valueAt(views.slice.field, z, y, x) });
        assert.deepEqual(energy.mesh.matrices[instanceId], [x - 8, z - 9.5, y - 8]);
    }
    applyFieldToViews(demo, views);
    assert.strictEqual(energy.field, demo, 'invalidated prediction restores demo on the same layer');
    energy.dispose();
    assert.equal(scene.objects.length, 0);
});

test('geometry overlay displays signed raw values only at fuel locations and preserves the original field', () => {
    const values = Array.from({ length: 20 }, () => Array.from({ length: 17 }, () => Array(17).fill(0)));
    values[0][0][0] = -0.01;
    values[19][0][0] = 0.02;
    const raw = createRawPredictionField({ status: 'PROVISIONAL_EXPLORATORY', field_shape_zyx: [20, 17, 17],
        raw_normalized_kappa_fission_zyx: values, negative_voxel_count: 1 });
    const scene = { objects: [], add(object) { this.objects.push(object); }, remove(object) { this.objects.splice(this.objects.indexOf(object), 1); } };
    const types = Array(289).fill('guide'); types[0] = 'fuel';
    const overlay = createFuelFieldOverlay(THREE, scene, { types });
    overlay.setField(raw); overlay.setVisible(true);
    assert.equal(overlay.count, 20);
    assert.deepEqual(scene.objects[0].matrices[0], [-8, -5.7, -8]);
    assert.equal(scene.objects[0].colors[0], fieldColor(raw, -0.01));
    assert.equal(scene.objects[0].colors[19], fieldColor(raw, 0.02));
    assert.equal(valueAt(raw, 0, 0, 0), -0.01);
    overlay.setSpacing(1.1);
    assert.deepEqual(scene.objects[0].matrices[0], [-8.8, -5.7, -8.8]);
    overlay.setField(createSyntheticField());
    assert.equal(overlay.count, 0);
    overlay.dispose();
});
