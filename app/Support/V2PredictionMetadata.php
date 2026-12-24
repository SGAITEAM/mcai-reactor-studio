<?php

namespace App\Support;

/** Whitelist and validate research annotations from the v2 inference service. */
final class V2PredictionMetadata
{
    private const COMPONENTS = ['k_model_disagreement', 'field_model_disagreement', 'mean_5_train_distance'];

    private static function number(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value);
    }

    private static function percentile(mixed $value): bool
    {
        return self::number($value) && $value >= 0 && $value <= 1;
    }

    public static function validate(array $body, array $features, int $negative, float $magnitude): ?array
    {
        if (($body['model_version'] ?? null) !== 'mcai_1024_development_960_v1' ||
            ($body['physical_acceptance'] ?? null) !== 'NOT_ASSESSED' ||
            ($body['negative_voxel_count'] ?? null) !== $negative ||
            ! self::number($body['negative_magnitude'] ?? null) ||
            abs($body['negative_magnitude'] - $magnitude) > 1e-12 ||
            ($body['uncertainty'] ?? null) !== null ||
            ($body['domain_of_applicability'] ?? null) !== null) {
            return null;
        }

        $risk = $body['risk_indicators'] ?? null;
        $domain = $body['feature_domain_information'] ?? null;
        if (! is_array($risk) || ! is_array($domain) ||
            ($risk['risk_status'] ?? null) !== 'PROVISIONAL_EXPLORATORY_UNCALIBRATED' ||
            ! is_array($risk['component_percentiles'] ?? null) ||
            ! self::percentile($risk['keff_risk_percentile'] ?? null) ||
            ! self::percentile($risk['field_risk_percentile'] ?? null)) {
            return null;
        }

        $components = [];
        $indicators = [];
        foreach (self::COMPONENTS as $key) {
            $value = $risk[$key] ?? null;
            $rank = $risk['component_percentiles'][$key] ?? null;
            if (! self::number($value) || $value < 0 || ! self::percentile($rank)) {
                return null;
            }
            $indicators[$key] = $value;
            $components[$key] = $rank;
        }
        if (abs($risk['field_risk_percentile'] - $components['field_model_disagreement']) > 1e-12 ||
            abs($risk['keff_risk_percentile'] - array_sum($components) / 3) > 1e-12) {
            return null;
        }

        $outside = $domain['outside_observed_development_features'] ?? null;
        if (! is_array($outside) || ! array_is_list($outside)) {
            return null;
        }
        foreach ($outside as $feature) {
            if (! is_string($feature) || ! in_array($feature, $features, true)) {
                return null;
            }
        }
        if (count(array_unique($outside)) !== count($outside)) {
            return null;
        }

        return [
            'model_version' => $body['model_version'],
            'negative_magnitude' => $magnitude,
            'physical_acceptance' => 'NOT_ASSESSED',
            'risk_indicators' => [
                ...$indicators,
                'keff_risk_percentile' => $risk['keff_risk_percentile'],
                'field_risk_percentile' => $risk['field_risk_percentile'],
                'component_percentiles' => $components,
                'risk_status' => 'PROVISIONAL_EXPLORATORY_UNCALIBRATED',
            ],
            'feature_domain_information' => [
                'outside_observed_development_features' => $outside,
                'warning' => 'Observed min/max are not physical validity guarantees',
            ],
        ];
    }
}
