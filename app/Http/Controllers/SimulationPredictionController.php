<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SimulationPredictionController extends Controller
{
    private const FEATURES = [
        'u235_enrichment_wt_percent', 'fuel_temperature_K', 'moderator_temperature_K',
        'coolant_pressure_MPa', 'elemental_boron_ppm', 'pin_pitch_cm',
        'pellet_radius_cm', 'insertion_percent',
    ];

    public function __invoke(Request $request)
    {
        $scenario = $request->input('scenario');
        if (! is_array($scenario) || count($scenario) !== count(self::FEATURES) ||
            array_diff(array_keys($scenario), self::FEATURES) || array_diff(self::FEATURES, array_keys($scenario))) {
            throw ValidationException::withMessages(['scenario' => 'Sekiz model girdisinin tamamı gerekli; ek alan kabul edilmez.']);
        }
        foreach ($scenario as $key => $value) {
            if (! (is_int($value) || is_float($value)) || ! is_finite((float) $value)) {
                throw ValidationException::withMessages(["scenario.$key" => 'Sonlu bir JSON sayısı gerekli.']);
            }
        }
        // No model training ranges are established in the manifest.
        if ($scenario['coolant_pressure_MPa'] <= 0 || $scenario['pellet_radius_cm'] <= 0 ||
            $scenario['pin_pitch_cm'] <= 0 || $scenario['insertion_percent'] < 0 || $scenario['insertion_percent'] > 100) {
            throw ValidationException::withMessages(['scenario' => 'Geçersiz fiziksel veya sokulma değeri.']);
        }
        $scenario = array_replace(array_fill_keys(self::FEATURES, null), $scenario);

        try {
            $response = Http::acceptJson()->timeout(25)->connectTimeout(3)
                ->post(rtrim(config('services.mcai_inference.url'), '/').'/api/v1/predict', ['scenario' => $scenario]);
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'Tahmin servisine ulaşılamıyor.'], 503);
        }

        if ($response->status() === 422) return response()->json(['message' => 'Model servisi girdileri reddetti.', 'errors' => ['scenario' => ['Girdileri kontrol edin.']]], 422);
        if ($response->status() === 503) return response()->json(['message' => 'Model servisi henüz hazır değil.'], 503);
        if (! $response->successful()) {
            Log::warning('MCAI inference service error', ['status' => $response->status()]);
            return response()->json(['message' => 'Tahmin servisi hata verdi.'], 502);
        }

        $body = $response->json();
        if (! is_array($body) || ! isset($body['keff'], $body['raw_normalized_kappa_fission_zyx'], $body['package_version'], $body['status']) ||
            ! is_numeric($body['keff']) || ! is_finite((float) $body['keff']) ||
            ! is_string($body['package_version']) || $body['package_version'] === '' ||
            $body['status'] !== 'PROVISIONAL_EXPLORATORY' ||
            ($body['field_shape_zyx'] ?? null) !== [20, 17, 17]) {
            return response()->json(['message' => 'Model yanıtı beklenen sözleşmeye uymuyor.'], 502);
        }
        $field = $body['raw_normalized_kappa_fission_zyx'];
        if (! is_array($field) || count($field) !== 20) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
        $negative = 0;
        foreach ($field as $layer) {
            if (! is_array($layer) || count($layer) !== 17) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
            foreach ($layer as $row) {
                if (! is_array($row) || count($row) !== 17) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
                foreach ($row as $value) {
                    if (! (is_int($value) || is_float($value)) || ! is_finite((float) $value)) return response()->json(['message' => 'Alan değeri geçersiz.'], 502);
                    if ($value < 0) $negative++;
                }
            }
        }
        return response()->json([
            'keff' => (float) $body['keff'],
            'raw_normalized_kappa_fission_zyx' => $field,
            'field_shape_zyx' => [20, 17, 17],
            'negative_voxel_count' => $negative,
            'package_version' => $body['package_version'],
            'status' => $body['status'],
            'uncertainty' => null, 'domain_of_applicability' => null, 'physical_acceptance' => null,
        ]);
    }
}
