// One fullscreen state for the existing Reactor Studio and its energy diagram.
export function mountStudioFullscreen(studio, buttons, { documentRef = document, windowRef = window, isConversion = () => false } = {}) {
    let expanded = false;
    let pending = false;
    const status = studio.querySelector?.('#energy-fullscreen-status');
    const refresh = () => {
        const open = documentRef.fullscreenElement === studio || expanded;
        studio.classList.toggle('energy-expanded', expanded);
        documentRef.body?.classList.toggle('energy-overlay-open', expanded);
        for (const button of buttons) {
            button.textContent = open ? 'Tam ekrandan çık' : 'Tam ekran';
            button.setAttribute('aria-pressed', String(open));
        }
        windowRef.dispatchEvent(new Event('resize'));
    };
    async function close() {
        if (documentRef.fullscreenElement === studio) {
            try { await documentRef.exitFullscreen(); } catch { /* Escape and page transitions may already have exited. */ }
        }
        expanded = false;
        if (status) status.textContent = '';
        refresh();
    }
    async function toggle() {
        if (pending) return;
        if (documentRef.fullscreenElement === studio || expanded) return close();
        pending = true;
        const requestedConversion = isConversion();
        try {
            if (typeof studio.requestFullscreen !== 'function') throw new Error('Fullscreen API desteklenmiyor');
            await studio.requestFullscreen();
            // A tab change can happen while a browser permission request is pending.
            if (requestedConversion && !isConversion()) await close();
        } catch {
            if (isConversion()) {
                expanded = true;
                if (status) status.textContent = 'Tarayıcı tam ekran açamadı; pencere içinde genişletildi.';
            }
            else buttons[0].title = 'Tam ekran bu tarayıcıda kullanılamıyor';
        } finally {
            pending = false;
            refresh();
        }
    }
    for (const button of buttons) button.addEventListener('click', () => { void toggle(); });
    documentRef.addEventListener('fullscreenchange', refresh);
    documentRef.addEventListener('keydown', event => {
        if (event.key === 'Escape' && expanded) { event.preventDefault(); void close(); }
    });
    windowRef.addEventListener('pagehide', () => { expanded = false; studio.classList.remove('energy-expanded'); documentRef.body?.classList.remove('energy-overlay-open'); });
    refresh();
    return { close, get expanded() { return expanded || documentRef.fullscreenElement === studio; } };
}
