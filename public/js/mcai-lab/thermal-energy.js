export const BEAVRS_CORE_MWT = 3411;
export const BEAVRS_ASSEMBLIES = 193;

export function calculateAssemblyEnergy(powerPercent, hours, efficiencyPercent) {
    if (![powerPercent, hours, efficiencyPercent].every(Number.isFinite) ||
        powerPercent < 0 || powerPercent > 100 || hours < 1 || hours > 24 ||
        efficiencyPercent < 20 || efficiencyPercent > 40) {
        throw new RangeError('Enerji varsayımları aralık dışında.');
    }
    const thermalMWt = BEAVRS_CORE_MWT / BEAVRS_ASSEMBLIES * powerPercent / 100;
    const thermalMWh = thermalMWt * hours;
    const electricMWhEquivalent = thermalMWh * efficiencyPercent / 100;
    return { thermalMWt, thermalMWh, electricMWhEquivalent,
        remainingMWh: thermalMWh - electricMWhEquivalent };
}
