import test from 'node:test';
import assert from 'node:assert/strict';
import { monteCarloRecommendation } from '../../public/js/mcai-lab/mc-recommendation.js';

const payload = (s6, s9, outside = []) => ({
    package_version: '0.2.0',
    feature_domain_information: { outside_observed_development_features: outside },
    risk_indicators: {
        field_risk_percentile: s6,
        keff_risk_percentile: s9,
        risk_status: 'PROVISIONAL_EXPLORATORY_UNCALIBRATED'
    }
});
test('either rank at or above the exploratory marker flags MC review', () => {
    assert.equal(monteCarloRecommendation(payload(.8, .2)).level, 'review');
    assert.equal(monteCarloRecommendation(payload(.2, .9)).level, 'review');
});
test('domain warning takes precedence even with low ranks', () => {
    assert.equal(monteCarloRecommendation(payload(.2, .2, ['coolant_pressure_MPa'])).level, 'outside');
});
test('lower ranks do not imply verified validity', () => {
    const r = monteCarloRecommendation(payload(.79, .79));
    assert.equal(r.level, 'unmarked');
    assert.match(r.reason, /dışlamaz/);
});
test('missing, stale or invalid data never produces an advisory', () => {
    assert.equal(monteCarloRecommendation(null), null);
    assert.equal(monteCarloRecommendation({...payload(.5,.5), package_version:'0.1.0'}), null);
    assert.equal(monteCarloRecommendation(payload(NaN,.5)), null);
    assert.equal(monteCarloRecommendation(payload(1.1,.5)), null);
});
