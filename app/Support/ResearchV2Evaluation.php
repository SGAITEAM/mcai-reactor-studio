<?php

namespace App\Support;

/** Read the exact, privately imported 1024-case graph snapshot. */
final class ResearchV2Evaluation
{
    private const SHA = 'da7b177655aac22b532af16577659de1f67eabdb9aeb48cc9a29607a43905d13';

    public static function load(array $model): array
    {
        $empty = ['available' => false, 'splits' => [], 'split_labels' => []];
        $path = storage_path('app/research/v2/evaluation.json');
        if (! is_file($path) || hash_file('sha256', $path) !== self::SHA) {
            return $empty;
        }
        try {
            $report = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            return $empty;
        }
        $summary = $model['research_v2'] ?? [];
        if (($report['package_version'] ?? null) !== ($model['package_version'] ?? null) ||
            ($report['model_version'] ?? null) !== ($model['model_version'] ?? null) ||
            ($report['manifest_sha256'] ?? null) !== ($summary['manifest_sha256'] ?? null) ||
            ($report['source_dataset_sha256'] ?? null) !== ($model['source_dataset_sha256'] ?? null) ||
            ($report['dataset_manifest_sha256'] ?? null) !== ($summary['dataset_manifest_sha256'] ?? null) ||
            count($report['splits']['cv_oof'] ?? []) !== 960 ||
            count($report['splits']['independent_test'] ?? []) !== 64) {
            return $empty;
        }
        return [
            'available' => true,
            'splits' => $report['splits'],
            'split_labels' => $report['split_labels'],
            'source' => $report['source'],
        ];
    }
}
