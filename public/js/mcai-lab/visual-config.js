export const visualConfig = Object.freeze({
    geometry: Object.freeze({
        dark: { background: '#1F2438', cladding: '#899BAE', pellet: '#475569', fuelHighlight: '#A9B9C9', control: '#7865B8', guide: '#2CB7C5', instrument: '#B7C5D3', particle: '#9BE7FF', glow: '#D9F7FF', fission: '#FFB86B' },
        light: { background: '#EEF2F8', cladding: '#6F8194', pellet: '#38465A', fuelHighlight: '#96A9BB', control: '#6957A8', guide: '#168D9C', instrument: '#687F94', particle: '#168BAE', glow: '#58BFD7', fission: '#D98738' },
    }),
    energy: Object.freeze(['#1F6FEB', '#2EC4B6', '#F4D35E', '#EE964B', '#D7263D']),
    // Scene dimensions are illustrative. OpenMC cladding thickness/gap is not verified.
    dimensions: Object.freeze({ claddingRadius: 0.39, pelletRadius: 0.29, guideRadius: 0.39, referencePitch: 1.25, referencePelletDiameter: 0.825 }),
});
