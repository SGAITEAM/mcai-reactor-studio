import test from 'node:test';
import assert from 'node:assert/strict';
import { solvePointKinetics, KINETICS_ASSUMPTIONS } from '../../public/js/mcai-lab/point-kinetics.js';

test('critical equilibrium stays stationary with a steady precursor initial condition', () => {
    const samples = solvePointKinetics();
    assert.equal(samples[0].normalizedPower, 1);
    assert.equal(samples[0].normalizedPrecursors, 1);
    for (const point of samples) {
        assert.ok(Math.abs(point.normalizedNeutrons - 1) < 1e-10);
        assert.ok(Math.abs(point.normalizedPrecursors - 1) < 1e-10);
        assert.equal(point.reactivity, 0);
    }
});

test('small positive and negative steps give opposite qualitative responses with positive populations', () => {
    const positive = solvePointKinetics({ reactivity: 0.0002 });
    const negative = solvePointKinetics({ reactivity: -0.0002 });
    assert.ok(positive.at(-1).normalizedPower > 1);
    assert.ok(positive.at(-1).normalizedPrecursors > 1);
    assert.ok(negative.at(-1).normalizedPower < 1);
    assert.ok(negative.at(-1).normalizedPrecursors < 1);
    for (const series of [positive, negative]) {
        assert.ok(series.every(point => point.normalizedNeutrons > 0 && point.normalizedPrecursors > 0));
        assert.equal(series[0].reactivity, 0);
        assert.equal(series.at(-1).timeSeconds, KINETICS_ASSUMPTIONS.durationSeconds);
    }
});

test('time step refinement converges without a sign change or runaway', () => {
    const coarse = solvePointKinetics({ reactivity: 0.0002, stepSeconds: 0.04 });
    const fine = solvePointKinetics({ reactivity: 0.0002, stepSeconds: 0.01 });
    assert.ok(Math.abs(coarse.at(-1).normalizedPower - fine.at(-1).normalizedPower) < 0.002);
    assert.throws(() => solvePointKinetics({ reactivity: 0.00021 }), RangeError);
    assert.throws(() => solvePointKinetics({ stepSeconds: 0 }), RangeError);
});
