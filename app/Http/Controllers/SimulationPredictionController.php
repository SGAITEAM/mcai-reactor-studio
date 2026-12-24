<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Support\V2PredictionMetadata;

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

        $url = rtrim((string) config('services.mcai_inference.url'), '/');
        $version = config('services.mcai_inference.api_version', 'v1');
        $packageVersion = match ($version) {
            'v1' => '0.1.0',
            'v2' => '0.2.0',
            default => null,
        };
        $key = (string) config('services.mcai_inference.api_key');
        $accessId = (string) config('services.mcai_inference.access_client_id');
        $accessSecret = (string) config('services.mcai_inference.access_client_secret');
        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $local = in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true);
        if ($packageVersion === null || strlen($key) < 32 || ! $host || parse_url($url, PHP_URL_USER) !== null ||
            parse_url($url, PHP_URL_PASS) !== null ||
            parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null ||
            ! in_array($scheme, ['http', 'https'], true) ||
            (! $local && ($scheme !== 'https' || $accessId === '' || $accessSecret === ''))) {
            return response()->json(['message' => 'Tahmin servisi bağlantı ayarları eksik.'], 503);
        }
        $headers = [];
        if ($accessId !== '' && $accessSecret !== '') {
            $headers = ['CF-Access-Client-Id' => $accessId, 'CF-Access-Client-Secret' => $accessSecret];
        }

        try {
            $response = Http::acceptJson()->withToken($key)->withHeaders($headers)
                ->withoutRedirecting()->timeout(25)->connectTimeout(3)
                ->post($url.'/api/'.$version.'/predict', ['scenario' => $scenario]);
        } catch (ConnectionException $exception) {
            preg_match('/cURL error (\d+)/i', $exception->getMessage(), $match);
            Log::warning('MCAI inference connection failed', [
                'api_version' => $version,
                'loopback' => $local,
                'curl_errno' => isset($match[1]) ? (int) $match[1] : null,
            ]);
            return response()->json(['message' => 'Tahmin servisine ulaşılamıyor.'], 503);
        }

        if ($response->status() === 422) return response()->json(['message' => 'Model servisi girdileri reddetti.', 'errors' => ['scenario' => ['Girdileri kontrol edin.']]], 422);
        if ($response->status() === 503) return response()->json(['message' => 'Model servisi henüz hazır değil.'], 503);
        if (in_array($response->status(), [301, 302, 303, 307, 308, 401, 403], true)) {
            return response()->json(['message' => 'Tahmin servisi yetkilendirme bağlantısı kullanılamıyor.'], 503);
        }
        if (! $response->successful()) {
            Log::warning('MCAI inference service error', ['status' => $response->status()]);
            return response()->json(['message' => 'Tahmin servisi hata verdi.'], 502);
        }

        $body = $response->json();
        if (! is_array($body) || ! isset($body['keff'], $body['raw_normalized_kappa_fission_zyx'], $body['package_version'], $body['status']) ||
            ! is_numeric($body['keff']) || ! is_finite((float) $body['keff']) ||
            $body['package_version'] !== $packageVersion ||
            $body['status'] !== 'PROVISIONAL_EXPLORATORY' ||
            ($body['field_shape_zyx'] ?? null) !== [20, 17, 17]) {
            return response()->json(['message' => 'Model yanıtı beklenen sözleşmeye uymuyor.'], 502);
        }
        $field = $body['raw_normalized_kappa_fission_zyx'];
        if (! is_array($field) || count($field) !== 20) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
        $negative = 0;
        $negativeMagnitude = 0.0;
        foreach ($field as $layer) {
            if (! is_array($layer) || count($layer) !== 17) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
            foreach ($layer as $row) {
                if (! is_array($row) || count($row) !== 17) return response()->json(['message' => 'Alan boyutu geçersiz.'], 502);
                foreach ($row as $value) {
                    if (! (is_int($value) || is_float($value)) || ! is_finite((float) $value)) return response()->json(['message' => 'Alan değeri geçersiz.'], 502);
                    if ($value < 0) {
                        $negative++;
                        $negativeMagnitude -= $value;
                    }
                }
            }
        }
        $result = [
            'keff' => (float) $body['keff'],
            'raw_normalized_kappa_fission_zyx' => $field,
            'field_shape_zyx' => [20, 17, 17],
            'negative_voxel_count' => $negative,
            'package_version' => $body['package_version'],
            'status' => $body['status'],
            'uncertainty' => null, 'domain_of_applicability' => null, 'physical_acceptance' => null,
        ];
        if ($version === 'v2') {
            $metadata = V2PredictionMetadata::validate($body, self::FEATURES, $negative, $negativeMagnitude);
            if ($metadata === null) {
                return response()->json(['message' => 'V2 model yanıtı beklenen sözleşmeye uymuyor.'], 502);
            }
            $result = array_replace($result, $metadata);
        }

        return response()->json($result);
    }
}
