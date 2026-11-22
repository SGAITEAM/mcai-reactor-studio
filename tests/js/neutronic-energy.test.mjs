import test from 'node:test';
import assert from 'node:assert/strict';
import { calculateAssemblyEnergy } from '../../public/js/mcai-lab/thermal-energy.js';
import { reactivity, educationalResponse, analyzeRawField } from '../../public/js/mcai-lab/neutronic-energy.js';

const model = (keff, package_version = '0.1.0') => ({ keff, package_version });
test('fixed-power formula is unchanged, educational response uses the pinned reference', () => {
    const baseline = calculateAssemblyEnergy(50, 8, 33);
    assert.equal(educationalResponse(null, model(1.1), 5, 50, 8, 33), null);
    assert.equal(educationalResponse(model(1.1), null, 5, 50, 8, 33), null);
    const reference = model(1.1);
    const equal = educationalResponse(reference, model(1.1), 5, 50, 8, 33);
    assert.equal(equal.powerFactor, 1);
    assert.equal(equal.thermalMWt, baseline.thermalMWt);
    const first = educationalResponse(reference, model(1.2), 5, 50, 8, 33);
    const second = educationalResponse(reference, model(1.3), 5, 50, 8, 33);
    assert.equal(first.deltaRho, reactivity(1.2) - reactivity(1.1));
    assert.equal(second.deltaRho, reactivity(1.3) - reactivity(1.1));
    assert.ok(second.thermalMWh > first.thermalMWh);
    assert.deepEqual(reference, model(1.1));
    assert.equal(educationalResponse(reference, model(20), 20, 50, 8, 33).powerFactor, 2);
    assert.equal(educationalResponse(model(20), model(.01), 20, 50, 8, 33).powerFactor, 0);
    assert.equal(calculateAssemblyEnergy(50, 8, 33).electricMWhEquivalent, baseline.electricMWhEquivalent);
});

test('incompatible versions, nonpositive keff and invalid educational coefficient fail', () => {
    assert.throws(() => educationalResponse(model(1.1), model(1.2, '0.2.0'), 5, 50, 8, 33), /sürümleri/);
    for (const keff of [0, -1, NaN, Infinity]) assert.throws(() => reactivity(keff), RangeError);
    assert.throws(() => educationalResponse(model(1.1), model(0), 5, 50, 8, 33), RangeError);
    assert.throws(() => educationalResponse(model(1.1), model(1.2), -1, 50, 8, 33), RangeError);
});

test('signed raw 20×17×17 field preserves every voxel and layer total', () => {
    assert.equal(analyzeRawField({}), null);
    const field = Array.from({ length: 20 }, (_, z) => Array.from({ length: 17 }, () =>
        Array.from({ length: 17 }, () => z === 3 ? -2 : z === 15 ? 4 : 1)));
    const body = { field_shape_zyx: [20, 17, 17], raw_normalized_kappa_fission_zyx: field };
    const summary = analyzeRawField(body);
    assert.equal(summary.axialSums[3], -578);
    assert.equal(summary.axialSums[15], 1156);
    assert.equal(summary.peakLayer, 15);
    assert.equal(summary.peakPositive, 4);
    assert.equal(summary.negativeCount, 289);
    assert.equal(field[3][0][0], -2);
    assert.throws(() => analyzeRawField({ ...body, field_shape_zyx: [17, 17, 20] }), RangeError);
    assert.throws(() => analyzeRawField({ ...body, raw_normalized_kappa_fission_zyx: field.map((plane, z) => z === 0 ? [Array(17).fill(NaN), ...plane.slice(1)] : plane) }), RangeError);
});
