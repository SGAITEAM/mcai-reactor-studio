// Slider bounds are UI navigation aids, not validated model training ranges.
export const parameters = [
    { key: 'u235_enrichment_wt_percent', label: 'U-235 zenginliği', unit: 'ağ. %', group: 'Yakıt', min: 2, max: 4.9, step: .01, initial: 3.45, decimals: 2 },
    { key: 'fuel_temperature_K', label: 'Yakıt sıcaklığı', unit: 'K', group: 'Yakıt', min: 600, max: 1200, step: 1, initial: 900, decimals: 0 },
    { key: 'elemental_boron_ppm', label: 'Elementel bor', unit: 'ppm', group: 'Moderatör', min: 0, max: 2000, step: 1, initial: 1000, decimals: 0 },
    { key: 'moderator_temperature_K', label: 'Moderatör sıcaklığı', unit: 'K', group: 'Moderatör', min: 550, max: 600, step: .1, initial: 575, decimals: 1 },
    { key: 'coolant_pressure_MPa', label: 'Soğutucu basıncı', unit: 'MPa', group: 'Moderatör', initial: 15.51320325, inputOnly: true, detail: 'Model paketindeki kayıtlı ilk senaryo değeri. Doğrulanmış slider sınırı yok.' },
    { key: 'pin_pitch_cm', label: 'Pin pitch', unit: 'cm', group: 'Geometri', min: 1.20, max: 1.30, step: .001, initial: 1.25, decimals: 3 },
    { key: 'pellet_diameter_cm', label: 'Yakıt pelet çapı', unit: 'cm', group: 'Geometri', min: .80, max: .85, step: .001, initial: .825, decimals: 3, detail: 'API için ikiye bölünerek pelet yarıçapına çevrilir.' },
];

export function formatValue(parameter, value) {
    return `${Number(value).toFixed(parameter.decimals).replace('.', ',')} ${parameter.unit}`;
}

export function validateConfiguration(parameter) {
    if (parameter.inputOnly) return Number.isFinite(parameter.initial);
    return [parameter.min, parameter.max, parameter.step, parameter.initial].every(Number.isFinite)
        && parameter.min < parameter.max && parameter.step > 0
        && parameter.initial >= parameter.min && parameter.initial <= parameter.max;
}

export function parametersForBounds(bounds = null) {
    if (!bounds) return parameters;
    return parameters.map(parameter => {
        const diameter = parameter.key === 'pellet_diameter_cm';
        const bound = bounds[diameter ? 'pellet_radius_cm' : parameter.key];
        if (!bound || !Number.isFinite(bound.lower) || !Number.isFinite(bound.upper) || bound.lower >= bound.upper)
            throw new RangeError('Model kapsamı verisi geçersiz.');
        const min = bound.lower * (diameter ? 2 : 1);
        const max = bound.upper * (diameter ? 2 : 1);
        const initial = (min + max) / 2;
        if (parameter.inputOnly) return { ...parameter, initial, detail: `Gözlenen kapsam: ${min}–${max} ${parameter.unit}; fiziksel geçerlilik sınırı değildir.` };
        return { ...parameter, min, max, initial };
    });
}

export function outsideObservedBounds(scenario, bounds) {
    if (!bounds) return [];
    return Object.entries(bounds).filter(([key, b]) =>
        Number.isFinite(scenario[key]) && (scenario[key] < b.lower || scenario[key] > b.upper)
    ).map(([key]) => key);
}

export function mountParameters(container, form, status, bounds = null) {
    const controls = new Map();
    for (const group of ['Yakıt', 'Moderatör', 'Geometri']) {
        const section = document.createElement('details');
        section.className = 'lab-parameter-group border rounded mb-2';
        section.open = group === 'Yakıt';
        const summary = document.createElement('summary');
        summary.className = 'fw-semibold px-3 py-2';
        summary.textContent = group;
        const body = document.createElement('div');
        body.className = 'px-3 pb-2';
        section.append(summary, body);
        container.append(section);

        for (const parameter of parametersForBounds(bounds).filter(item => item.group === group)) {
            const wrapper = document.createElement('div');
            wrapper.className = 'lab-parameter py-2 border-top';
            const label = document.createElement('label');
            label.className = 'form-label fw-semibold mb-1';
            label.htmlFor = `parameter-${parameter.key}`;
            label.textContent = parameter.label;
            const row = document.createElement('div');
            row.className = 'lab-parameter-row';
            const control = document.createElement('input');
            control.id = label.htmlFor;
            control.name = parameter.key;
            control.setAttribute('aria-label', parameter.label);
            if (parameter.inputOnly) {
                control.type = 'number';
                control.step = 'any';
                control.required = true;
                control.className = 'form-control';
                control.value = String(parameter.initial);
                row.append(control, document.createTextNode(parameter.unit));
            } else {
                control.type = 'range';
                control.className = 'form-range mb-0';
                control.min = String(parameter.min);
                control.max = String(parameter.max);
                control.step = String(parameter.step);
                control.value = String(parameter.initial);
                const output = document.createElement('output');
                output.className = 'lab-parameter-value text-heading fw-semibold';
                output.htmlFor = control.id;
                output.value = formatValue(parameter, control.value);
                control.addEventListener('input', () => { output.value = formatValue(parameter, control.value); status.textContent = ''; });
                row.append(control, output);
            }
            const bounds = document.createElement('div');
            bounds.className = 'd-flex justify-content-between small text-body-secondary mt-1';
            if (parameter.inputOnly) bounds.textContent = parameter.detail;
            else for (const value of [parameter.min, parameter.max]) {
                const span = document.createElement('span');
                span.textContent = formatValue(parameter, value);
                bounds.append(span);
            }
            if (parameter.detail && !parameter.inputOnly) label.title = parameter.detail;
            wrapper.append(label, row, bounds);
            body.append(wrapper);
            controls.set(parameter.key, control);
        }
    }
    return controls;
}

export function buildScenario(controls, insertion) {
    const scenario = {};
    for (const parameter of parameters) {
        const control = controls.get(parameter.key);
        if (!control || (parameter.inputOnly && !control.value.trim())) throw new Error(`${parameter.label}: değer gerekli.`);
        const value = Number(control.value);
        if (!Number.isFinite(value) || (parameter.inputOnly && value <= 0) || (parameter.inputOnly && !control.checkValidity())) throw new Error(`${parameter.label}: geçerli bir sayı girin.`);
        const min = control.min === undefined || control.min === '' ? parameter.min : Number(control.min);
        const max = control.max === undefined || control.max === '' ? parameter.max : Number(control.max);
        if (!parameter.inputOnly && (value < min || value > max)) throw new Error(`${parameter.label}: arayüz sınırları dışında.`);
        if (parameter.key === 'pellet_diameter_cm') scenario.pellet_radius_cm = value / 2;
        else scenario[parameter.key] = value;
    }
    const percent = Number(insertion.value);
    if (!Number.isFinite(percent) || percent < 0 || percent > 100) throw new Error('Kontrol çubuğu sokulması geçersiz.');
    scenario.insertion_percent = percent;
    return {
        u235_enrichment_wt_percent: scenario.u235_enrichment_wt_percent,
        fuel_temperature_K: scenario.fuel_temperature_K,
        moderator_temperature_K: scenario.moderator_temperature_K,
        coolant_pressure_MPa: scenario.coolant_pressure_MPa,
        elemental_boron_ppm: scenario.elemental_boron_ppm,
        pin_pitch_cm: scenario.pin_pitch_cm,
        pellet_radius_cm: scenario.pellet_radius_cm,
        insertion_percent: scenario.insertion_percent,
    };
}
