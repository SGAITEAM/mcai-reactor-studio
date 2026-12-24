<?php

namespace App\Support;

use RuntimeException;

/** Read-only report derived from the transferred v2 research records. */
final class ResearchV2
{
    public const FIGURES = ['low', 'middle', 'high', 'largest_k_model_disagreement'];
    private const MANIFEST_SHA = '048b05e5409c73b8fa54425e758bf240ec83335472c8a84aa8b8c8d50843c9da';

    public static function load(): array
    {
        $manifestPath = base_path('services/inference-package-v2/model_manifest.json');
        $summaryPath = storage_path('app/research/v2/summary.json');
        if (! is_file($manifestPath) || ! is_file($summaryPath) ||
            hash_file('sha256', $manifestPath) !== self::MANIFEST_SHA) {
            throw new RuntimeException('V2 research evidence unavailable.');
        }
        $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $summary = json_decode(file_get_contents($summaryPath), true, 512, JSON_THROW_ON_ERROR);
        if (($summary['manifest_sha256'] ?? null) !== self::MANIFEST_SHA ||
            ($summary['package_version'] ?? null) !== '0.2.0' ||
            ($summary['model_version'] ?? null) !== $manifest['model_version'] ||
            ($summary['source_dataset_sha256'] ?? null) !== $manifest['source_dataset_sha256'] ||
            ($summary['counts']['total'] ?? null) !== 1024 ||
            ($summary['counts']['development'] ?? null) !== 960 ||
            ($summary['counts']['independent_test'] ?? null) !== 64 ||
            ($summary['oof']['keff_weights'] ?? null) !== [15, 85] ||
            ($summary['independent_primary']['keff_weights'] ?? null) !== [50, 50] ||
            ($summary['shap']['development_count'] ?? null) !== 960) {
            throw new RuntimeException('V2 research evidence mismatch.');
        }
        foreach (['keff', 'field'] as $target) {
            $rows = $summary['shap'][$target] ?? [];
            if (count($rows) !== 8 || array_diff($manifest['feature_order'], array_column($rows, 'feature'))) {
                throw new RuntimeException('V2 SHAP data mismatch.');
            }
            $sum = 0.0;
            foreach ($rows as $row) {
                $percent = $row['percent'] ?? null;
                if (! is_numeric($percent) || ! is_finite((float) $percent) || $percent < 0 || $percent > 100) {
                    throw new RuntimeException('V2 SHAP data invalid.');
                }
                $sum += $percent;
            }
            if (abs($sum - 100) > 1e-6) {
                throw new RuntimeException('V2 SHAP shares mismatch.');
            }
        }
        foreach ([$summary['oof']['keff_mae'] ?? null, $summary['oof']['field_relative_l2'] ?? null,
            $summary['independent_primary']['new_keff_mae'] ?? null, $summary['independent_primary']['new_field_relative_l2'] ?? null,
            $summary['independent_primary']['old_keff_mae'] ?? null, $summary['independent_primary']['old_field_relative_l2'] ?? null] as $value) {
            if (! is_numeric($value) || ! is_finite((float) $value) || $value < 0) {
                throw new RuntimeException('V2 research metric invalid.');
            }
        }
        foreach ($manifest['feature_order'] as $feature) {
            $profile = $summary['shap']['axial'][$feature] ?? null;
            if (! is_array($profile) || ! array_is_list($profile) || count($profile) !== 20) {
                throw new RuntimeException('V2 SHAP axial profile invalid.');
            }
            foreach ($profile as $value) {
                if (! is_numeric($value) || ! is_finite((float) $value) || $value < 0) {
                    throw new RuntimeException('V2 SHAP axial value invalid.');
                }
            }
        }
        return [
            ...$manifest,
            // Compatibility projection for the existing laboratory summary only;
            // the protected Python manifest is not modified.
            'selection' => [
                'keff' => ['cv_mae' => $summary['oof']['keff_mae']],
                'field' => ['cv_relative_l2' => $summary['oof']['field_relative_l2']],
            ],
            'research_v2' => $summary,
        ];
    }

    public static function figure(string $rule): ?string
    {
        if (! in_array($rule, self::FIGURES, true)) {
            return null;
        }
        $name = 'waterfall_'.$rule.'.svg';
        $path = storage_path('app/research/v2/'.$name);
        $model = self::load();
        $expected = $model['research_v2']['figure_sha256'][$name] ?? null;
        return is_file($path) && is_string($expected) && hash_file('sha256', $path) === $expected ? $path : null;
    }
}
