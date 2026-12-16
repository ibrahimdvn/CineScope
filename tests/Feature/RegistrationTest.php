<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_form_does_not_request_a_verification_code(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertDontSee('Kodu Gönder');
        $response->assertDontSee('E-Posta Doğrulama Kodu');
    }

    public function test_user_can_register_without_email_verification(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'CineScope Test',
            'email' => 'cinescope-registration@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'cinescope-registration@example.test',
        ]);
    }

    public function test_registered_user_can_log_in(): void
    {
        $user = User::create([
            'name' => 'CineScope Login Test',
            'email' => 'cinescope-login@example.test',
            'password' => Hash::make('test-password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'test-password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }
}
