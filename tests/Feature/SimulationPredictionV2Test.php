<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimulationPredictionV2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.mcai_inference.api_version' => 'v2',
            'services.mcai_inference.url' => 'http://127.0.0.1:8002',
            'services.mcai_inference.api_key' => bin2hex(random_bytes(32)),
            'services.mcai_inference.access_client_id' => null,
            'services.mcai_inference.access_client_secret' => null,
        ]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
        $user->id = 1;
        $this->actingAs($user);
    }

    private function scenario(): array
    {
        return [
            'u235_enrichment_wt_percent' => 1.6, 'fuel_temperature_K' => 566.483,
            'moderator_temperature_K' => 566.483, 'coolant_pressure_MPa' => 15.51320325,
            'elemental_boron_ppm' => 975.0, 'pin_pitch_cm' => 1.25984,
            'pellet_radius_cm' => 0.39218, 'insertion_percent' => 50.0,
        ];
    }

    private function body(): array
    {
        $field = array_fill(0, 20, array_fill(0, 17, array_fill(0, 17, 0.0)));
        $field[0][0][0] = -0.000001;
        return [
            'keff' => 0.98, 'raw_normalized_kappa_fission_zyx' => $field,
            'field_shape_zyx' => [20, 17, 17], 'package_version' => '0.2.0',
            'model_version' => 'mcai_1024_development_960_v1', 'status' => 'PROVISIONAL_EXPLORATORY',
            'negative_voxel_count' => 1, 'negative_magnitude' => 0.000001,
            'physical_acceptance' => 'NOT_ASSESSED',
            'risk_indicators' => [
                'k_model_disagreement' => 0.001, 'field_model_disagreement' => 0.02,
                'mean_5_train_distance' => 0.3, 'keff_risk_percentile' => 0.5,
                'field_risk_percentile' => 0.75,
                'component_percentiles' => [
                    'k_model_disagreement' => 0.5, 'field_model_disagreement' => 0.75,
                    'mean_5_train_distance' => 0.25,
                ],
                'risk_status' => 'PROVISIONAL_EXPLORATORY_UNCALIBRATED',
                'unknown_field' => 'must not be forwarded',
            ],
            'feature_domain_information' => [
                'outside_observed_development_features' => ['pin_pitch_cm'],
                'warning' => 'not a validity guarantee',
            ],
        ];
    }

    public function test_v2_preserves_field_and_only_validated_metadata(): void
    {
        Http::fake(['127.0.0.1:8002/*' => Http::response($this->body())]);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
            ->assertOk()
            ->assertJsonPath('package_version', '0.2.0')
            ->assertJsonPath('model_version', 'mcai_1024_development_960_v1')
            ->assertJsonPath('physical_acceptance', 'NOT_ASSESSED')
            ->assertJsonPath('raw_normalized_kappa_fission_zyx.0.0.0', -0.000001)
            ->assertJsonPath('negative_voxel_count', 1)
            ->assertJsonPath('risk_indicators.keff_risk_percentile', 0.5)
            ->assertJsonPath('feature_domain_information.outside_observed_development_features.0', 'pin_pitch_cm')
            ->assertJsonMissingPath('risk_indicators.unknown_field');
        Http::assertSent(fn ($req) => $req->url() === 'http://127.0.0.1:8002/api/v2/predict'
            && $req['scenario'] == $this->scenario());
    }

    public function test_version_mismatch_and_invalid_metadata_are_rejected(): void
    {
        $body = $this->body();
        $badRisk = $body;
        $badRisk['risk_indicators']['field_risk_percentile'] = 1.1;
        $badDomain = $body;
        $badDomain['feature_domain_information']['outside_observed_development_features'] = ['unknown'];
        Http::fakeSequence()->push([...$body, 'package_version' => '0.1.0'])
            ->push([...$body, 'negative_voxel_count' => 2])
            ->push($badRisk)->push($badDomain);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
                ->assertStatus(502);
        }
    }

    public function test_unknown_api_version_does_not_send_request(): void
    {
        config(['services.mcai_inference.api_version' => 'invalid']);
        Http::fake();
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_live_v2_reference_when_explicitly_enabled(): void
    {
        $key = getenv('MCAI_TEST_V2_KEY');
        $path = getenv('MCAI_TEST_V2_REFERENCE');
        if (! $key || ! $path) {
            $this->markTestSkipped('Opt-in loopback v2 integration test.');
        }
        $reference = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        config(['services.mcai_inference.api_key' => $key]);
        $body = $this->postJson(route('simulation-lab.predict'), ['scenario' => $reference['scenario']])
            ->assertOk()->json();
        $this->assertEqualsWithDelta($reference['keff'], $body['keff'], 1e-7);
        $this->assertSame($reference['negative_count'], $body['negative_voxel_count']);
        $max = 0.0;
        foreach ($reference['field'] as $z => $layer) {
            foreach ($layer as $y => $row) {
                foreach ($row as $x => $value) {
                    $max = max($max, abs($value - $body['raw_normalized_kappa_fission_zyx'][$z][$y][$x]));
                }
            }
        }
        $this->assertLessThan(1e-12, $max);
        foreach ($reference['risk'] as $name => $value) {
            $this->assertEqualsWithDelta($value, $body['risk_indicators'][$name], 1e-7);
        }
    }
}
