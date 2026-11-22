// One delayed-neutron-group teaching model. These values are illustrative assumptions,
// not constants inferred from MCAI, BEAVRS, or an OpenMC calculation.
export const KINETICS_ASSUMPTIONS = Object.freeze({
    beta: 0.0065,            // delayed fraction, dimensionless (assumed)
    lambdaPerSecond: 0.08,  // precursor decay constant, s^-1 (assumed)
    generationSeconds: 0.001, // prompt neutron generation time, s (assumed)
    durationSeconds: 60,
    stepAtSeconds: 2,
    defaultStepSeconds: 0.02,
    maxAbsoluteReactivity: 0.0002, // ±20 pcm, educational scenarios only
});

export const KINETICS_SCENARIOS = Object.freeze({
    critical: { label: 'Kritik denge', reactivity: 0 },
    positive: { label: 'Küçük pozitif adım (+20 pcm)', reactivity: 0.0002 },
    negative: { label: 'Küçük negatif adım (−20 pcm)', reactivity: -0.0002 },
});

export function solvePointKinetics({ reactivity = 0, stepSeconds = KINETICS_ASSUMPTIONS.defaultStepSeconds,
    durationSeconds = KINETICS_ASSUMPTIONS.durationSeconds, stepAtSeconds = KINETICS_ASSUMPTIONS.stepAtSeconds,
    beta = KINETICS_ASSUMPTIONS.beta, lambdaPerSecond = KINETICS_ASSUMPTIONS.lambdaPerSecond,
    generationSeconds = KINETICS_ASSUMPTIONS.generationSeconds } = {}) {
    if (![reactivity, stepSeconds, durationSeconds, stepAtSeconds, beta, lambdaPerSecond, generationSeconds].every(Number.isFinite) ||
        Math.abs(reactivity) > KINETICS_ASSUMPTIONS.maxAbsoluteReactivity || stepSeconds <= 0 || stepSeconds > 0.05 ||
        durationSeconds <= 0 || durationSeconds > 120 || stepAtSeconds < 0 || stepAtSeconds > durationSeconds ||
        beta <= 0 || beta >= 1 || lambdaPerSecond <= 0 || generationSeconds <= 0) {
        throw new RangeError('Eğitimsel kinetik parametreleri veya reaktivite adımı geçersiz.');
    }
    const count = Math.ceil(durationSeconds / stepSeconds);
    if (count > 12000) throw new RangeError('Zaman adımı fazla küçük.');
    let neutron = 1;
    let precursor = beta / (generationSeconds * lambdaPerSecond); // stationary at rho=0
    const initialPrecursor = precursor;
    const samples = [{ timeSeconds: 0, reactivity: 0, normalizedPower: 1,
        normalizedNeutrons: 1, normalizedPrecursors: 1 }];
    // Backward Euler on the coupled 2x2 system; never clip negative populations.
    for (let i = 1; i <= count; i++) {
        const t = Math.min(i * stepSeconds, durationSeconds);
        const previousTime = (i - 1) * stepSeconds;
        const dt = t - previousTime;
        const rho = t > stepAtSeconds ? reactivity : 0;
        const a = (rho - beta) / generationSeconds;
        const b = beta / generationSeconds;
        const upperLeft = 1 - dt * a;
        const lowerRight = 1 + dt * lambdaPerSecond;
        const det = upperLeft * lowerRight - dt * dt * lambdaPerSecond * b;
        const nextNeutron = (lowerRight * neutron + dt * lambdaPerSecond * precursor) / det;
        const nextPrecursor = (upperLeft * precursor + dt * b * neutron) / det;
        if (!Number.isFinite(nextNeutron) || !Number.isFinite(nextPrecursor) || nextNeutron <= 0 || nextPrecursor <= 0)
            throw new RangeError('Sayısal çözüm pozitif ve sonlu kalmadı.');
        neutron = nextNeutron;
        precursor = nextPrecursor;
        samples.push({ timeSeconds: t, reactivity: rho, normalizedPower: neutron,
            normalizedNeutrons: neutron, normalizedPrecursors: precursor / initialPrecursor });
    }
    return samples;
}
