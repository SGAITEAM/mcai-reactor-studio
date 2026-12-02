<?php

namespace App\Support;

use JsonException;

/** Read-only, optional evidence. The report is kept outside public/ and never returned verbatim. */
class ResearchEvaluation
{
    public static function load(array $manifest, ?string $path = null): array
    {
        $empty = ['ranges' => [], 'splits' => [], 'source' => null, 'available' => false];
        $path ??= storage_path('app/research/model-evaluation.json');
        if (!is_file($path)) {
            return $empty;
        }

        try {
            $report = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            return $empty;
        }
        if (!is_array($report)
            || ($report['package_version'] ?? null) !== ($manifest['package_version'] ?? null)
            || ($report['dataset_manifest_sha256'] ?? null) !== ($manifest['dataset_manifest_sha256'] ?? null)
            || !is_string($report['source'] ?? null)
            || trim($report['source']) === '') {
            return $empty;
        }

        $features = $manifest['feature_order'];
        $ranges = [];
        preg_match('/^(\d+) train with 5-fold CV/', $manifest['selection']['selection_data'] ?? '', $trainingMatch);
        if (is_array($report['training_features'] ?? null)
            && isset($trainingMatch[1]) && count($report['training_features']) === (int) $trainingMatch[1]) {
            foreach ($report['training_features'] as $row) {
                if (!self::validFeatures($row, $features)) {
                    $ranges = [];
                    break;
                }
                foreach ($features as $feature) {
                    $value = (float) $row[$feature];
                    $ranges[$feature] = [min($ranges[$feature][0] ?? $value, $value), max($ranges[$feature][1] ?? $value, $value)];
                }
            }
        }

        $splits = [];
        foreach (['cv_oof', 'calibration', 'independent_test'] as $split) {
            if (!is_array($report['splits'][$split] ?? null)) {
                continue;
            }
            $records = [];
            $seen = [];
            foreach ($report['splits'][$split] as $row) {
                if (!is_array($row) || !is_string($row['scenario_id'] ?? null)
                    || trim($row['scenario_id']) === '' || isset($seen[$row['scenario_id']])
                    || !self::finite($row['reference_keff'] ?? null)
                    || !self::finite($row['predicted_keff'] ?? null)
                    || ($split === 'cv_oof' && (!is_int($row['fold'] ?? null) || $row['fold'] < 1 || $row['fold'] > 5))) {
                    $records = [];
                    break;
                }
                $seen[$row['scenario_id']] = true;
                $record = [
                    'scenario_id' => $row['scenario_id'],
                    'reference_keff' => (float) $row['reference_keff'],
                    'predicted_keff' => (float) $row['predicted_keff'],
                    'absolute_error' => abs((float) $row['reference_keff'] - (float) $row['predicted_keff']),
                ];
                if ($split === 'cv_oof') {
                    $record['fold'] = $row['fold'];
                }
                if (self::finite($row['field_error_l2'] ?? null) && self::finite($row['field_reference_l2'] ?? null)
                    && $row['field_error_l2'] >= 0 && $row['field_reference_l2'] > 0) {
                    $record['field_relative_l2'] = (float) $row['field_error_l2'] / (float) $row['field_reference_l2'];
                }
                if (self::validFeatures($row['features'] ?? null, $features)) {
                    $record['features'] = array_map('floatval', array_intersect_key($row['features'], array_flip($features)));
                }
                $records[] = $record;
            }
            if ($records !== []) {
                $splits[$split] = $records;
            }
        }

        return ['ranges' => $ranges, 'splits' => $splits,
            'source' => basename(str_replace('\\', '/', $report['source'])), 'available' => $ranges !== [] || $splits !== []];
    }

    private static function finite(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value);
    }

    private static function validFeatures(mixed $row, array $features): bool
    {
        if (!is_array($row) || array_diff(array_keys($row), $features) !== [] || array_diff($features, array_keys($row)) !== []) {
            return false;
        }
        foreach ($features as $feature) {
            if (!self::finite($row[$feature])) {
                return false;
            }
        }
        return true;
    }
}
