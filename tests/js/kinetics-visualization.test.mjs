import test from 'node:test';
import assert from 'node:assert/strict';
import { solvePointKinetics } from '../../public/js/mcai-lab/point-kinetics.js';
import { KINETICS_CHARTS, chartPoints } from '../../public/js/mcai-lab/kinetics-charts.js';
import { createKineticsPlayback } from '../../public/js/mcai-lab/kinetics-panel.js';

test('all four charts reference exact solver samples and respect the visible time', () => {
    const samples = solvePointKinetics({ reactivity: 0.0002 });
    for (const [key] of KINETICS_CHARTS) {
        const points = chartPoints(samples, key, 12, 120);
        assert.ok(points.length <= 120);
        assert.equal(points[0].value, samples[0][key]);
        assert.ok(points.every(point => point.timeSeconds <= 12 &&
            point.value === samples.find(sample => sample.timeSeconds === point.timeSeconds)[key]));
        assert.equal(points.at(-1).value, samples.findLast(sample => sample.timeSeconds <= 12)[key]);
    }
});

test('start, pause, speed and reset cancel pending animation work and keep solver independent', () => {
    let nextId = 0;
    const callbacks = new Map();
    const history = [];
    const player = createKineticsPlayback({ onFrame: seconds => history.push(seconds),
        requestFrame: callback => { const id = ++nextId; callbacks.set(id, callback); return id; },
        cancelFrame: id => { callbacks.delete(id); } });
    function advance(now) { const [id, callback] = callbacks.entries().next().value; callbacks.delete(id); callback(now); }
    player.setSpeed(5);
    player.start(); advance(100); advance(1100);
    assert.equal(player.seconds, 5);
    player.pause();
    assert.equal(callbacks.size, 0);
    assert.equal(player.running, false);
    player.start(); advance(2000); advance(3000);
    assert.equal(player.seconds, 10);
    player.reset();
    assert.equal(player.seconds, 0);
    assert.equal(history.at(-1), 0);
    assert.equal(callbacks.size, 0);
});
