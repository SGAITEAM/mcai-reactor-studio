// Exploratory UI priority rule, not a calibrated error threshold or an MC budget.
export const REVIEW_RANK = 0.8;

export function monteCarloRecommendation(payload) {
    if (payload?.package_version !== '0.2.0') return null;
    const outside = payload.feature_domain_information?.outside_observed_development_features;
    const risk = payload.risk_indicators;
    if (!Array.isArray(outside) || risk?.risk_status !== 'PROVISIONAL_EXPLORATORY_UNCALIBRATED') return null;
    const s6 = risk.field_risk_percentile;
    const s9 = risk.keff_risk_percentile;
    if (![s6, s9].every(v => Number.isFinite(v) && v >= 0 && v <= 1)) return null;
    if (outside.length) return { level: 'outside', priority: 'Kapsam dışı', title: 'Monte Carlo ile yeniden değerlendirme önerilir.',
        reason: 'En az bir girdi gözlenen geliştirme aralığının dışında.' };
    const marked = [];
    if (s6 >= REVIEW_RANK) marked.push('S6 · 3B alan');
    if (s9 >= REVIEW_RANK) marked.push('S9 · birleşik');
    if (marked.length) return { level: 'review', priority: 'Doğrulama önceliği', title: 'Yeni Monte Carlo doğrulaması önerilir.',
        reason: `${marked.join(' ve ')} keşifsel 0,80 öncelik işaretini geçti veya bu değere eşit.` };
    return { level: 'unmarked', priority: 'Düşük doğrulama önceliği', title: 'Ek Monte Carlo doğrulaması öncelikli görünmüyor.',
        reason: 'Model göstergeleri yüksek hesaplama önceliği göstermiyor. Bu sonuç doğrulama ihtiyacını dışlamaz.' };
}
