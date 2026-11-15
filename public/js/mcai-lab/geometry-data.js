// BEAVRS 2.0.2, Figure 14: 1-based G positions converted to zero-based [y,x].
// The local project's OpenMC geometry source has not been independently compared.
export const guidePositions = Object.freeze([
    [2, 5], [2, 8], [2, 11], [3, 3], [3, 13],
    [5, 2], [5, 5], [5, 8], [5, 11], [5, 14],
    [8, 2], [8, 5], [8, 11], [8, 14],
    [11, 2], [11, 5], [11, 8], [11, 11], [11, 14],
    [13, 3], [13, 13], [14, 5], [14, 8], [14, 11],
]);
export const instrumentPosition = Object.freeze([8, 8]);

export function createGeometryLayout(positions = guidePositions, instrument = instrumentPosition) {
    const types = Array(17 * 17).fill('fuel');
    const seen = new Set();
    for (const [y, x] of positions) {
        if (!Number.isInteger(y) || !Number.isInteger(x) || y < 0 || y >= 17 || x < 0 || x >= 17) {
            throw new RangeError('Kılavuz konumu 17×17 içinde olmalıdır.');
        }
        if (seen.has(y * 17 + x)) throw new RangeError('Kılavuz konumları benzersiz olmalıdır.');
        seen.add(y * 17 + x);
        types[y * 17 + x] = 'guide';
    }
    const [iy, ix] = instrument;
    if (!Number.isInteger(iy) || !Number.isInteger(ix) || iy < 0 || iy >= 17 || ix < 0 || ix >= 17 || seen.has(iy * 17 + ix)) {
        throw new RangeError('Merkezi enstrümantasyon tüpü ayrı bir 17×17 konumunda olmalıdır.');
    }
    types[iy * 17 + ix] = 'instrument';
    return {
        source: 'BEAVRS-2.0.2-figure-14',
        types,
        groups: [{ id: 'control-bank', label: '24 absorban çubuklu kontrol kümesi', positions, insertion: 0 }],
    };
}

export function setGroupInsertion(layout, groupId, percent) {
    if (!Number.isFinite(percent) || percent < 0 || percent > 100) throw new RangeError('Sokulma oranı 0–100 olmalıdır.');
    const group = layout.groups.find(item => item.id === groupId);
    if (!group) throw new RangeError('Kontrol grubu bulunamadı.');
    group.insertion = percent;
}
