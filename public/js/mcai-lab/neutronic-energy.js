import { calculateAssemblyEnergy } from './thermal-energy.js';

export function reactivity(keff) {
    if (!Number.isFinite(keff) || keff <= 0) throw new RangeError('k-effective pozitif ve sonlu olmalı.');
    return (keff - 1) / keff;
}

// Visual teaching rule, not a reactor kinetics or OpenMC power calculation.
export function educationalResponse(reference, prediction, sensitivity, powerPercent, hours, efficiencyPercent) {
    if (!reference || !prediction) return null;
    if (!reference.package_version || reference.package_version !== prediction.package_version)
        throw new RangeError('Referans ve tahmin model sürümleri uyuşmuyor.');
    if (!Number.isFinite(sensitivity) || sensitivity < 0 || sensitivity > 20)
        throw new RangeError('Eğitimsel duyarlılık 0–20 arasında olmalı.');
    const rhoReference = reactivity(reference.keff);
    const rho = reactivity(prediction.keff);
    const deltaRho = rho - rhoReference;
    const powerFactor = Math.max(0, Math.min(2, 1 + sensitivity * deltaRho));
    const initial = calculateAssemblyEnergy(powerPercent, hours, efficiencyPercent);
    return {
        rhoReference, rho, deltaRho, powerFactor,
        thermalMWt: initial.thermalMWt * powerFactor,
        thermalMWh: initial.thermalMWh * powerFactor,
        electricMWhEquivalent: initial.electricMWhEquivalent * powerFactor,
        remainingMWh: initial.remainingMWh * powerFactor,
    };
}

export function analyzeRawField(prediction) {
    const field = prediction?.raw_normalized_kappa_fission_zyx;
    if (!field) return null;
    if (prediction.field_shape_zyx?.join(',') !== '20,17,17' || field.length !== 20)
        throw new RangeError('Ham alan 20×17×17 [z,y,x] boyutunda olmalı.');
    const axialSums = [];
    let peakPositive = null;
    let negativeCount = 0;
    for (const plane of field) {
        if (!Array.isArray(plane) || plane.length !== 17) throw new RangeError('Ham alan boyutu geçersiz.');
        let total = 0;
        for (const row of plane) {
            if (!Array.isArray(row) || row.length !== 17) throw new RangeError('Ham alan boyutu geçersiz.');
            for (const value of row) {
                if (!Number.isFinite(value)) throw new RangeError('Ham alanda sonlu olmayan voxel var.');
                total += value;
                if (value < 0) negativeCount++;
                if (value > 0 && (peakPositive === null || value > peakPositive)) peakPositive = value;
            }
        }
        axialSums.push(total);
    }
    const peakLayer = axialSums.indexOf(Math.max(...axialSums));
    return { axialSums, peakPositive, peakLayer, negativeCount };
}
