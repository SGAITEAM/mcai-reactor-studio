<?php

namespace App\Support;

use RuntimeException;

class ResearchModelSummary
{
    public static function load(): array
    {
        if (config('services.mcai_inference.api_version') === 'v2') {
            return ResearchV2::load();
        }
        $path = base_path('services/inference-package/model_manifest.json');
        if (!is_file($path)) {
            throw new RuntimeException('Inference model manifesti bulunamadı.');
        }

        $manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['status'] ?? null) !== 'PROVISIONAL_EXPLORATORY' ||
            !is_numeric($manifest['selection']['keff']['cv_mae'] ?? null) ||
            !is_numeric($manifest['selection']['field']['cv_relative_l2'] ?? null)) {
            throw new RuntimeException('Araştırma performansı manifestte doğrulanamadı.');
        }

        return $manifest;
    }
}
