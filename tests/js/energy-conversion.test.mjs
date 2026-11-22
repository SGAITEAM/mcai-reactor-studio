import test from 'node:test';
import assert from 'node:assert/strict';
import { BEAVRS_CORE_MWT, BEAVRS_ASSEMBLIES, calculateAssemblyEnergy } from '../../public/js/mcai-lab/thermal-energy.js';
import { mountEnergyConversion } from '../../public/js/mcai-lab/energy-conversion.js';

test('assembly power and energy follow BEAVRS equal-share and fixed-efficiency assumptions', () => {
    const nominal = BEAVRS_CORE_MWT / BEAVRS_ASSEMBLIES;
    for (const percent of [0, 50, 100]) {
        const result = calculateAssemblyEnergy(percent, 8, 33);
        assert.equal(result.thermalMWt, nominal * percent / 100);
        assert.equal(result.thermalMWh, result.thermalMWt * 8);
        assert.equal(result.electricMWhEquivalent, result.thermalMWh * .33);
        assert.equal(result.remainingMWh, result.thermalMWh - result.electricMWhEquivalent);
    }
    assert.equal(calculateAssemblyEnergy(0, 8, 33).electricMWhEquivalent, 0);
    assert.ok(Math.abs(calculateAssemblyEnergy(100, 24, 20).thermalMWh - nominal * 24) < 1e-12);
    assert.ok(Math.abs(calculateAssemblyEnergy(100, 1, 40).electricMWhEquivalent - nominal * .4) < 1e-12);
    for (const args of [[-1, 8, 33], [101, 8, 33], [50, 0, 33], [50, 25, 33], [50, 8, 19], [50, 8, 41], [NaN, 8, 33]])
        assert.throws(() => calculateAssemblyEnergy(...args), RangeError);
});

class Element {
    constructor(value = '') { this.value = value; this.textContent = ''; this.listeners = {}; this.children = []; this.attributes = {}; this.className = ''; this.dataset = {}; this.style = {}; this.classList = { values: new Set(), add: name => this.classList.values.add(name), toggle: (name, on) => { if (on) this.classList.values.add(name); else this.classList.values.delete(name); } }; }
    addEventListener(type, listener) { (this.listeners[type] ??= []).push(listener); }
    dispatch(type) { for (const listener of this.listeners[type] ?? []) listener({ key: type, preventDefault() {} }); }
    setAttribute(name, value) { this.attributes[name] = value; }
    replaceChildren() { this.children = []; this.textContent = ''; }
    append(...children) { this.children.push(...children); }
}

test('controls retain settings across tab visibility and clear stale MCAI prediction', () => {
    const nodes = new Map();
    for (const [id, value] of [['energy-power', '50'], ['energy-hours', '8'], ['energy-efficiency', '33'], ['energy-animation-toggle', ''], ['energy-reset', ''], ['energy-component-detail', ''], ['energy-mcai-prediction', ''], ['energy-neutronic-settings', ''], ['energy-sensitivity', '5'], ['energy-sensitivity-value', ''], ['energy-reference', ''], ['energy-reference-scenario', ''], ['energy-set-reference', ''], ['energy-clear-reference', ''], ['energy-neutronic-status', ''], ['energy-neutronic-values', ''], ['energy-rho-delta', ''], ['energy-power-factor', ''], ['energy-result-mode', ''], ['energy-field-status', ''], ['energy-field-metrics', ''], ['energy-axial-chart', '']]) nodes.set(`#${id}`, new Element(value));
    for (const key of ['power', 'hours', 'efficiency', 'thermal-mw', 'thermal-mwh', 'electric-mwh', 'remaining-mwh']) nodes.set(`[data-energy="${key}"]`, new Element());
    const component = new Element(); component.dataset.component = 'steam';
    const fixedMode = new Element('fixed'); fixedMode.checked = true;
    const neutronicMode = new Element('neutronic'); neutronicMode.checked = false;
    const root = { hidden: false, querySelector: selector => nodes.get(selector), querySelectorAll: selector => selector === '[data-component]' ? [component] : [fixedMode, neutronicMode], style: { properties: {}, setProperty(key, value) { this.properties[key] = value; } }, classList: new Element().classList };
    const previousWindow = globalThis.window;
    const previousDocument = globalThis.document;
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    globalThis.document = { createElement: () => new Element() };
    try {
        const panel = mountEnergyConversion(root);
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /8,84 MWt/);
        component.listeners.keydown[0]({ key: 'Enter', preventDefault() {} });
        assert.equal(nodes.get('#energy-component-detail').children[0].textContent, 'Buhar jeneratörü');
        assert.ok(nodes.get('#energy-component-detail').classList.values.has('is-selected'));
        assert.ok(component.classList.values.has('selected'));
        nodes.get('#energy-power').value = '0'; nodes.get('#energy-power').dispatch('input');
        assert.match(nodes.get('[data-energy="electric-mwh"]').textContent, /0,00 MWh/);
        assert.ok(root.classList.values.has('energy-idle'));
        root.hidden = true; root.hidden = false;
        assert.equal(nodes.get('#energy-power').value, '0');
        panel.setPrediction({ keff: 1.12345678, package_version: '1', negative_voxel_count: 42 });
        assert.match(nodes.get('#energy-mcai-prediction').children[0].textContent, /1\.1234568.*42 negatif voxel/);
        fixedMode.checked = false; neutronicMode.checked = true; neutronicMode.dispatch('change');
        assert.match(nodes.get('#energy-neutronic-status').textContent, /Referans senaryo gerekli/);
        assert.equal(nodes.get('#energy-result-mode').textContent, 'Sabit güç varsayımı');
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /0,00 MWt/);
        nodes.get('#energy-set-reference').dispatch('click');
        assert.match(nodes.get('#energy-reference').textContent, /Referans #1/);
        assert.match(nodes.get('#energy-reference').textContent, /Model v1/);
        assert.match(nodes.get('#energy-power-factor').textContent, /1,00|1\.00/);
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /0,00 MWt/);
        nodes.get('#energy-power').value = '50'; nodes.get('#energy-power').dispatch('input');
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /8,84 MWt/);
        panel.setPrediction({ keff: 1.2, package_version: '1', negative_voxel_count: 0 });
        assert.match(nodes.get('#energy-reference').textContent, /1\.1234568/);
        assert.match(nodes.get('#energy-power-factor').textContent, /1\./);
        assert.equal(nodes.get('#energy-result-mode').textContent, 'Nötronik Etki · eğitimsel güç tepkisi');
        assert.notEqual(nodes.get('[data-energy="thermal-mw"]').textContent, '8,84 MWt');
        panel.setPrediction({ keff: 1.2, package_version: '2', negative_voxel_count: 0 });
        assert.match(nodes.get('#energy-neutronic-status').textContent, /sürümleri uyuşmuyor/);
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /8,84 MWt/);
        assert.equal(nodes.get('#energy-result-mode').textContent, 'Sabit güç varsayımı');
        panel.setPrediction(null);
        assert.equal(nodes.get('#energy-mcai-prediction').textContent, 'Henüz MCAI tahmini yapılmadı.');
        assert.match(nodes.get('#energy-reference').textContent, /Referans #1/);
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /8,84 MWt/);
        nodes.get('#energy-clear-reference').dispatch('click');
        assert.equal(nodes.get('#energy-reference').textContent, 'Referans seçilmedi.');
        assert.match(nodes.get('[data-energy="thermal-mw"]').textContent, /8,84 MWt/);
        fixedMode.checked = true; neutronicMode.checked = false; fixedMode.dispatch('change');
        nodes.get('#energy-animation-toggle').dispatch('click');
        assert.equal(panel.paused, true);
        nodes.get('#energy-reset').dispatch('click');
        assert.equal(nodes.get('#energy-power').value, '50');
        assert.equal(panel.paused, false);
    } finally { globalThis.window = previousWindow; globalThis.document = previousDocument; }
});
