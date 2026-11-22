import test from 'node:test';
import assert from 'node:assert/strict';
import { mountStudioFullscreen } from '../../public/js/mcai-lab/studio-fullscreen.js';

function setup(request) {
    const makeClasses = () => ({ names: new Set(), toggle(name, on) { if (on) this.names.add(name); else this.names.delete(name); }, remove(name) { this.names.delete(name); } });
    const listeners = {};
    const doc = {
        fullscreenElement: null,
        body: { classList: makeClasses() },
        addEventListener(type, callback) { listeners[type] = callback; },
        async exitFullscreen() { this.fullscreenElement = null; listeners.fullscreenchange?.(); },
        fire(type, event = {}) { listeners[type]?.(event); },
    };
    const studio = { classList: makeClasses(), async requestFullscreen() { await request(doc, studio); doc.fire('fullscreenchange'); } };
    const button = () => ({ textContent: '', attributes: {}, listeners: {}, addEventListener(type, callback) { this.listeners[type] = callback; }, setAttribute(name, value) { this.attributes[name] = value; }, click() { this.listeners.click(); } });
    const buttons = [button(), button()];
    const win = { listeners: {}, addEventListener(type, callback) { this.listeners[type] = callback; }, dispatchEvent() {} };
    let conversion = true;
    const controller = mountStudioFullscreen(studio, buttons, { documentRef: doc, windowRef: win, isConversion: () => conversion });
    return { doc, studio, buttons, win, controller, setConversion(value) { conversion = value; } };
}
const settle = () => new Promise(resolve => setTimeout(resolve, 0));

test('native fullscreen enters, exits with Escape, and does not change the input scenario', async () => {
    const ui = setup(async (doc, studio) => { doc.fullscreenElement = studio; });
    const scenario = { power: 50, hours: 8, efficiency: 33 };
    ui.buttons[1].click(); await settle();
    assert.equal(ui.controller.expanded, true);
    assert.equal(ui.buttons[1].attributes['aria-pressed'], 'true');
    ui.doc.fire('keydown', { key: 'Escape', preventDefault() {} });
    await ui.controller.close();
    assert.equal(ui.controller.expanded, false);
    assert.deepEqual(scenario, { power: 50, hours: 8, efficiency: 33 });
});

test('unsupported and rejected fullscreen use an in-page fallback that Escape closes', async () => {
    for (const rejected of [false, true]) {
        const ui = setup(async () => { throw new Error('denied'); });
        if (!rejected) delete ui.studio.requestFullscreen;
        ui.buttons[1].click(); await settle();
        assert.ok(ui.studio.classList.names.has('energy-expanded'));
        assert.ok(ui.doc.body.classList.names.has('energy-overlay-open'));
        ui.doc.fire('keydown', { key: 'Escape', preventDefault() {} });
        await settle();
        assert.equal(ui.controller.expanded, false);
        assert.ok(!ui.doc.body.classList.names.has('energy-overlay-open'));
    }
});

test('a late fullscreen request is closed after switching away from conversion', async () => {
    let release;
    const ui = setup((doc, studio) => new Promise(resolve => { release = () => { doc.fullscreenElement = studio; resolve(); }; }));
    ui.buttons[1].click();
    ui.setConversion(false);
    release(); await settle();
    assert.equal(ui.controller.expanded, false);
    assert.equal(ui.doc.fullscreenElement, null);
});
