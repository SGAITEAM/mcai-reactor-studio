<?php

namespace Tests\Feature;

use App\Models\User;
// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_lab_uses_compact_columns_and_vuexy_collapsible_menu_labels(): void
    {
        $user = new User(['name' => 'Demo Kullanıcı', 'email' => 'user@demo.com']);
        $user->id = 1;

        $this->actingAs($user)->get('/simulation-lab')->assertOk()
            ->assertSee('class="lab-workspace"', false)
            ->assertSee('class="lab-parameters-column"', false)
            ->assertSee('class="lab-results-column"', false)
            ->assertSee('<div>Simülasyon Laboratuvarı</div>', false)
            ->assertSee('<div>Model ve Veri</div>', false);
    }

    public function test_login_uses_the_compact_mcai_form(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('MCAI')
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('password.request'), false)
            ->assertDontSee('auth-login-illustration')
            ->assertDontSee('MenuMood');
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('landing')
            ->assertSee('MCAI')
            ->assertSee(route('login'), false)
            ->assertDontSee('pixinvents')
            ->assertDontSee('Buy Now');
    }

    public function test_authenticated_user_is_redirected_from_home_to_dashboard(): void
    {
        $user = new User(['name' => 'Demo Kullanıcı', 'email' => 'user@demo.com']);
        $user->id = 1;

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_guest_cannot_access_the_simulation_lab(): void
    {
        $this->get('/simulation-lab')->assertRedirect(route('login'));
    }
}
