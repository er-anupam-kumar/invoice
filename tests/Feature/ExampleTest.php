<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_active_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'active-user@example.com',
            'password' => 'CorrectPassword123!',
            'is_active' => true,
        ]);
        $this->get(route('login'))->assertOk();

        $response = $this->post(route('login'), [
            '_token' => session()->token(),
            'email' => $user->email,
            'password' => 'CorrectPassword123!',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_is_not_logged_in_even_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive-user@example.com',
            'password' => 'CorrectPassword123!',
            'is_active' => false,
        ]);
        $this->get(route('login'))->assertOk();

        $response = $this->post(route('login'), [
            '_token' => session()->token(),
            'email' => $user->email,
            'password' => 'CorrectPassword123!',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'This account is inactive or suspended.',
        ]);
        $this->assertGuest();
    }
}
