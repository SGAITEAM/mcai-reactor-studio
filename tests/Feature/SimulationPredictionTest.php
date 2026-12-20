<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimulationPredictionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.mcai_inference.api_key' => 'test-only-inference-service-key-32-characters']);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
    }

    private function scenario(): array
    {
        return [
            'u235_enrichment_wt_percent' => 1.6,
            'fuel_temperature_K' => 566.483,
            'moderator_temperature_K' => 566.483,
            'coolant_pressure_MPa' => 15.51320325,
            'elemental_boron_ppm' => 975.0,
            'pin_pitch_cm' => 1.25984,
            'pellet_radius_cm' => 0.39218,
            'insertion_percent' => 50.0,
        ];
    }

    private function signedIn(): void
    {
        $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
        $user->id = 1;
        $this->actingAs($user);
    }

    public function test_authenticated_proxy_preserves_real_response_and_negative_voxels(): void
    {
        $this->signedIn();
        $field = array_fill(0, 20, array_fill(0, 17, array_fill(0, 17, 0.0)));
        $field[0][0][0] = -0.000001;
        Http::fake(['127.0.0.1:8001/*' => Http::response([
            'keff' => 0.9813608305658503, 'raw_normalized_kappa_fission_zyx' => $field,
            'field_shape_zyx' => [20, 17, 17], 'package_version' => '0.1.0',
            'status' => 'PROVISIONAL_EXPLORATORY',
        ])]);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
            ->assertOk()->assertJsonPath('keff', 0.9813608305658503)
            ->assertJsonPath('negative_voxel_count', 1)
            ->assertJsonPath('raw_normalized_kappa_fission_zyx.0.0.0', -0.000001)
            ->assertJsonPath('status', 'PROVISIONAL_EXPLORATORY');
        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:8001/api/v1/predict'
            && $request['scenario'] == $this->scenario());
    }

    public function test_rejects_missing_extra_and_invalid_values_before_proxy(): void
    {
        $this->signedIn();
        Http::fake();
        $scenario = $this->scenario();
        unset($scenario['coolant_pressure_MPa']);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $scenario])->assertUnprocessable();
        $this->postJson(route('simulation-lab.predict'), ['scenario' => [...$this->scenario(), 'extra' => 1]])->assertUnprocessable();
        $this->postJson(route('simulation-lab.predict'), ['scenario' => [...$this->scenario(), 'pin_pitch_cm' => '1.25']])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_service_errors_are_mapped_without_exposing_internals(): void
    {
        $this->signedIn();
        Http::fakeSequence()->push(['detail' => 'internal path'], 422)
            ->push(['detail' => 'internal path'], 503)
            ->push(['detail' => 'internal path'], 500);
        foreach ([422, 503, 502] as $expected) {
            $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
                ->assertStatus($expected)->assertDontSee('internal path');
        }
    }

    public function test_guest_cannot_call_proxy(): void
    {
        Http::fake();
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_connection_and_malformed_field_fail_closed(): void
    {
        $this->signedIn();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('private endpoint'));
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
            ->assertStatus(503)->assertDontSee('private endpoint');
    }

    public function test_remote_service_receives_server_only_credentials(): void
    {
        $this->signedIn();
        config([
            'services.mcai_inference.url' => 'https://inference.example.test',
            'services.mcai_inference.access_client_id' => 'test-access-id',
            'services.mcai_inference.access_client_secret' => 'test-access-secret',
        ]);
        Http::fake(['inference.example.test/*' => Http::response([], 503)]);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
            ->assertStatus(503)->assertDontSee('test-access-secret')
            ->assertDontSee('test-only-inference-service-key');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization',
            'Bearer test-only-inference-service-key-32-characters')
            && $request->hasHeader('CF-Access-Client-Id', 'test-access-id')
            && $request->hasHeader('CF-Access-Client-Secret', 'test-access-secret'));
    }

    public function test_missing_key_or_insecure_remote_url_fails_without_sending(): void
    {
        $this->signedIn();
        Http::fake();
        config(['services.mcai_inference.api_key' => '']);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])->assertStatus(503);
        config(['services.mcai_inference.api_key' => str_repeat('x', 32),
            'services.mcai_inference.url' => 'http://inference.example.test']);
        $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_upstream_access_errors_are_sanitized(): void
    {
        $this->signedIn();
        Http::fakeSequence()->push('private-access-page', 302, ['Location' => 'https://other.example.test'])
            ->push('private-access-page', 401)->push('private-access-page', 403);
        foreach ([302, 401, 403] as $status) {
            $this->postJson(route('simulation-lab.predict'), ['scenario' => $this->scenario()])
                ->assertStatus(503)->assertDontSee('private-access-page');
        }
    }
}
