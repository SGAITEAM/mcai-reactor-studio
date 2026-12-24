<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->assertFalse(Route::has('register'));
    }

    public function test_guests_cannot_create_accounts(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'registration-check@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'registration-check@example.com',
        ]);
    }

    public function test_login_screen_does_not_link_to_registration(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Hesap oluştur');
    }
}
