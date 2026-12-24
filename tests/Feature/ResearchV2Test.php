<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ResearchV2;
use App\Support\ResearchV2Evaluation;
use Tests\TestCase;

class ResearchV2Test extends TestCase
{
    private function useV2(): void
    {
        if (! is_file(base_path('services/inference-package-v2/model_manifest.json')) ||
            ! is_file(storage_path('app/research/v2/summary.json'))) {
            $this->markTestSkipped('Private v2 research bundle not installed.');
        }
        config(['services.mcai_inference.api_version' => 'v2']);
    }

    private function signIn(): void
    {
        $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
        $user->id = 1;
        $this->actingAs($user);
    }

    public function test_v2_views_distinguish_development_and_independent_test(): void
    {
        $this->useV2();
        $this->signIn();
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('1.024')->assertSee('960')->assertSee('0,003720')
            ->assertSee('0,003339')->assertSee('%15 XGBoost + %85 CatBoost')
            ->assertSee('%50/%50')->assertSee('45,55')->assertSee('98,61');
        $this->get(route('model-data'))->assertOk()
            ->assertSee('0,030854')->assertSee('0,027622')->assertSee('Yayımlanmadı')
            ->assertSee('Dört geliştirme kaydı')->assertSee('Kayıtlı SHAP waterfall örnekleri');
        $this->get(route('simulation-lab'))->assertOk()
            ->assertSee('data-research-bounds', false)->assertSee('Global SHAP açıklaması')
            ->assertSee('lab-v2-risk', false)->assertDontSee('SHAP verileri henüz sağlanmıyor');
    }

    public function test_figures_require_login_and_are_allowlisted(): void
    {
        $this->useV2();
        $this->get(route('model-data.shap', 'low'))->assertRedirect();
        $this->signIn();
        foreach (ResearchV2::FIGURES as $rule) {
            $this->get(route('model-data.shap', $rule))->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->get(route('model-data.shap', 'unknown'))->assertNotFound();
        config(['services.mcai_inference.api_version' => 'v1']);
        $this->get(route('model-data.shap', 'low'))->assertNotFound();
    }

    public function test_v1_view_is_unchanged_when_selected(): void
    {
        config(['services.mcai_inference.api_version' => 'v1']);
        $this->signIn();
        $this->get(route('dashboard'))->assertOk()->assertSee('512')->assertDontSee('960 geliştirme kaydı');
        $this->get(route('model-data'))->assertOk()->assertSee('0,006102');
    }

    public function test_v2_verified_scenario_graphs_use_distinct_splits_and_equal_pairs(): void
    {
        $this->useV2();
        if (! is_file(storage_path('app/research/v2/evaluation.json'))) {
            $this->markTestSkipped('Private v2 evaluation snapshot not installed.');
        }
        $report = ResearchV2Evaluation::load(ResearchV2::load());
        $this->assertTrue($report['available']);
        $this->assertCount(960, $report['splits']['cv_oof']);
        $this->assertCount(64, $report['splits']['independent_test']);
        $this->assertArrayNotHasKey('old_absolute_error', $report['splits']['cv_oof'][0]);
        $this->assertArrayHasKey('old_absolute_error', $report['splits']['independent_test'][0]);
        $this->get(route('model-data'))->assertRedirect();
        $this->signIn();
        $this->get(route('model-data'))->assertOk()
            ->assertSee('model-evaluation-data', false)
            ->assertSee('data-model-chart="paired_field"', false)
            ->assertSee('960 OOF · %15/%85 (keşifsel)')
            ->assertSee('64 birincil test · %50/%50 (sabit)');
    }
}
