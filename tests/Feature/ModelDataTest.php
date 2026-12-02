<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ResearchEvaluation;
use App\Support\ResearchModelSummary;
use Tests\TestCase;

class ModelDataTest extends TestCase
{
    public function test_model_page_requires_login_and_shows_manifest_without_fake_charts(): void
    {
        $this->get(route('model-data'))->assertRedirect();
        $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
        $user->id = 1;
        $this->actingAs($user)->get(route('model-data'))->assertOk()
            ->assertSee('0,006102')->assertSee('0,004368')
            ->assertSee('Henüz tamamlanmadı')
            ->assertSee('Eğitim satırları yok')
            ->assertDontSee('id="model-evaluation-data"', false);
    }

    public function test_optional_research_evidence_requires_matching_manifest_and_paired_records(): void
    {
        $manifest = ResearchModelSummary::load();
        $path = tempnam(sys_get_temp_dir(), 'mcai-evidence-');
        try {
            $this->assertFalse(ResearchEvaluation::load($manifest, $path)['available']);
            $features = array_fill_keys($manifest['feature_order'], 1.0);
            $report = [
                'package_version' => $manifest['package_version'],
                'dataset_manifest_sha256' => $manifest['dataset_manifest_sha256'],
                'source' => '/private/research/paired-v1.json',
                'training_features' => array_fill(0, 464, $features),
                'splits' => ['cv_oof' => [
                    ['scenario_id' => 'unit-case', 'fold' => 1, 'reference_keff' => 1.0,
                        'predicted_keff' => 0.99, 'field_error_l2' => 0.02,
                        'field_reference_l2' => 1.0, 'features' => $features],
                ]],
            ];
            file_put_contents($path, json_encode($report));
            $loaded = ResearchEvaluation::load($manifest, $path);
            $this->assertTrue($loaded['available']);
            $this->assertSame('paired-v1.json', $loaded['source']);
            $this->assertEqualsWithDelta(0.01, $loaded['splits']['cv_oof'][0]['absolute_error'], 1e-12);
            $this->assertEqualsWithDelta(0.02, $loaded['splits']['cv_oof'][0]['field_relative_l2'], 1e-12);
            $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
            $user->id = 1;
            $this->actingAs($user);
            $rendered = view('model-data.index', ['model' => $manifest, 'evaluation' => $loaded])->render();
            $this->assertStringContainsString('id="model-evaluation-data"', $rendered);
            $this->assertStringContainsString('unit-case', $rendered);
            $report['dataset_manifest_sha256'] = 'different-dataset';
            file_put_contents($path, json_encode($report));
            $this->assertFalse(ResearchEvaluation::load($manifest, $path)['available']);
        } finally {
            unlink($path);
        }
    }

    public function test_missing_manifest_view_has_safe_empty_state(): void
    {
        $user = new User(['name' => 'Test', 'email' => 'test@example.test']);
        $user->id = 1;
        $this->actingAs($user);
        $html = view('model-data.index', ['model' => null, 'evaluation' => ['ranges' => [], 'splits' => [], 'source' => null]])->render();
        $this->assertStringContainsString('Araştırma kaydı kullanılamıyor', $html);
        $this->assertStringNotContainsString('0,006102', $html);
    }
}
