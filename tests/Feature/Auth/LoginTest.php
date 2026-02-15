<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * T030: Test login page is rendered
     */
    public function test_login_page_is_rendered(): void
    {
        $response = $this->get('/login');
        
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    /**
     * T031: Test user can login with valid credentials
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        // Create a user
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        // Attempt login
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/login', [
                'email' => 'test@example.com',
                'password' => 'password123',
                '_token' => 'test-token',
            ]);

        // Assert user is authenticated
        $this->assertAuthenticatedAs($user, 'web');
        
        // Assert redirected to home
        $response->assertRedirect('/');
    }

    /**
     * T032: Test login fails with invalid credentials
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        // Create a user
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        // Attempt login with wrong password
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrongpassword',
                '_token' => 'test-token',
            ]);

        // Assert user is not authenticated
        $this->assertGuest();
        
        // Assert validation error
        $response->assertSessionHasErrors('email');
    }

    /**
     * T033: Test login fails with missing fields
     */
    public function test_login_fails_with_missing_fields(): void
    {
        // Attempt login with missing email
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/login', [
                'password' => 'password123',
                '_token' => 'test-token',
            ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // Attempt login with missing password
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/login', [
                'email' => 'test@example.com',
                '_token' => 'test-token',
            ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();

        // Attempt login with both fields missing
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/login', [
                '_token' => 'test-token',
            ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    /**
     * T034: Test authenticated user is redirected from login page
     */
    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        // Create and authenticate a user
        $user = User::factory()->create();
        $this->actingAs($user);

        // Attempt to access login page
        $response = $this->get('/login');

        // Assert redirected away from login page
        $response->assertRedirect('/');
    }
}
