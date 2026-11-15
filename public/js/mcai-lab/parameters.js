// These seven ranges were supplied by the researcher for the UI prototype.
// They do not assert compatibility with the current V2 model feature contract.
// Initial values and steps control the UI only; they are not experimental defaults.
export const parameters = [
    { key: 'u235_enrichment', label: 'U-235 zenginliği', unit: '%', group: 'Yakıt', detail: 'Yakıtın U-235 izotop payı.', min: 2, max: 4.9, step: 0.01, initial: 3.45, decimals: 2 },
    { key: 'fuel_temperature', label: 'Yakıt sıcaklığı', unit: 'K', group: 'Yakıt', detail: 'Yakıt sıcaklığı.', min: 600, max: 1200, step: 1, initial: 900, decimals: 0 },
    { key: 'boron', label: 'Bor konsantrasyonu', unit: 'ppm', group: 'Moderatör', detail: 'Moderatörde çözünen bor.', min: 0, max: 2000, step: 1, initial: 1000, decimals: 0 },
    { key: 'moderator_temperature', label: 'Moderatör sıcaklığı', unit: 'K', group: 'Moderatör', detail: 'Moderatör sıcaklığı.', min: 550, max: 600, step: 0.1, initial: 575, decimals: 1 },
    { key: 'moderator_density', label: 'Moderatör yoğunluğu', unit: 'g/cm³', group: 'Moderatör', detail: 'Moderatörün kütle yoğunluğu.', min: 0.70, max: 0.75, step: 0.001, initial: 0.725, decimals: 3 },
    { key: 'pin_pitch', label: 'Pin pitch', unit: 'cm', group: 'Geometri', detail: 'Pin merkezleri arasındaki mesafe.', min: 1.20, max: 1.30, step: 0.001, initial: 1.25, decimals: 3 },
    { key: 'pellet_diameter', label: 'Yakıt pelet çapı', unit: 'cm', group: 'Geometri', detail: 'Yakıt peletinin çapı.', min: 0.80, max: 0.85, step: 0.001, initial: 0.825, decimals: 3 },
    { key: 'inlet_flow', label: 'Giriş akışı', unit: null, group: 'Diğer fiziksel koşullar', detail: 'Senaryo kodundaki birim ve sınırlar doğrulanmayı bekliyor.', min: null, max: null, step: null, initial: null, decimals: null },
];

export function formatValue(parameter, value) {
    return `${Number(value).toFixed(parameter.decimals).replace('.', ',')} ${parameter.unit}`;
}

export function validateConfiguration(parameter) {
    if (parameter.min === null || parameter.max === null || parameter.step === null || parameter.initial === null) return false;
    if (![parameter.min, parameter.max, parameter.step, parameter.initial].every(Number.isFinite)) return false;
    return parameter.min < parameter.max && parameter.step > 0 && parameter.initial >= parameter.min && parameter.initial <= parameter.max;
}

export function mountParameters(container, form, status) {
    const sliders = new Map();
    for (const group of ['Yakıt', 'Moderatör', 'Geometri', 'Diğer fiziksel koşullar']) {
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

        for (const parameter of parameters.filter(item => item.group === group)) {
            const configured = validateConfiguration(parameter);
            const wrapper = document.createElement('div');
            wrapper.className = 'lab-parameter py-2 border-top';
            const heading = document.createElement('div');
            heading.className = 'd-flex align-items-center gap-2 mb-2';
            const label = document.createElement('label');
            label.className = 'form-label fw-semibold mb-0';
            label.htmlFor = `parameter-${parameter.key}`;
            label.textContent = parameter.label;
            const info = document.createElement('span');
            info.className = 'text-body-secondary';
            info.title = parameter.detail;
            info.setAttribute('aria-label', parameter.detail);
            info.textContent = 'ⓘ';
            heading.append(label, info);

            const row = document.createElement('div');
            row.className = 'lab-parameter-row';
            const slider = document.createElement('input');
            slider.type = 'range';
            slider.className = 'form-range mb-0';
            slider.id = label.htmlFor;
            slider.name = parameter.key;
            slider.disabled = !configured;
            slider.setAttribute('aria-label', `${parameter.label} sürgüsü`);
            const output = document.createElement('output');
            output.className = 'lab-parameter-value text-heading fw-semibold';
            output.htmlFor = slider.id;
            if (configured) {
                slider.min = String(parameter.min);
                slider.max = String(parameter.max);
                slider.step = String(parameter.step);
                slider.value = String(parameter.initial);
                output.value = formatValue(parameter, slider.value);
                slider.addEventListener('input', () => {
                    output.value = formatValue(parameter, slider.value);
                    status.textContent = '';
                });
                sliders.set(parameter.key, slider);
            } else {
                output.value = 'Doğrulama bekliyor';
            }
            row.append(slider, output);

            const bounds = document.createElement('div');
            bounds.className = 'd-flex justify-content-between small text-body-secondary mt-1';
            if (configured) {
                const min = document.createElement('span');
                const max = document.createElement('span');
                min.textContent = formatValue(parameter, parameter.min);
                max.textContent = formatValue(parameter, parameter.max);
                bounds.append(min, max);
            } else {
                bounds.textContent = 'Sınır ve birim doğrulanmadı';
            }
            wrapper.append(heading, row, bounds);
            body.append(wrapper);
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        status.className = 'small mt-3 text-info';
        status.textContent = 'Tahmin servisi henüz bağlı değil. Sonuç üretilmedi.';
    });
    return sliders;
}
