<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * T011: Test that the registration page is rendered
     */
    public function test_registration_page_is_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Auth/Register'));
    }

    /**
     * T012: Test that a user can register with valid data
     */
    public function test_user_can_register_with_valid_data(): void
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', array_merge($userData, ['_token' => 'test-token']));
        
        // Assert redirected to home
        $response->assertRedirect('/');
        
        // Assert user was created in database
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        // Assert user is authenticated after registration
        $user = User::where('email', 'john@example.com')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user, 'web');
    }

    /**
     * T013: Test that registration fails with duplicate email
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        $initialUserCount = User::count();
        
        // Create existing user
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $userData = [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', array_merge($userData, ['_token' => 'test-token']));

        // Assert validation error (Laravel returns 302 redirect back with errors)
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        
        // Assert user was not authenticated
        $this->assertGuest();
        
        // Assert only one user was added (the existing one, not the duplicate)
        $this->assertCount($initialUserCount + 1, User::all());
    }

    /**
     * T014: Test that registration fails with invalid data
     */
    public function test_registration_fails_with_invalid_data(): void
    {
        $initialUserCount = User::count();
        
        // Test missing name
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'email' => 'test@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['name']);

        // Test missing email
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'name' => 'John Doe',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['email']);

        // Test invalid email format
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'name' => 'John Doe',
                'email' => 'invalid-email',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['email']);

        // Test missing password
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'name' => 'John Doe',
                'email' => 'test@example.com',
                'password_confirmation' => 'password123',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['password']);

        // Test weak password (less than 8 characters)
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'name' => 'John Doe',
                'email' => 'test@example.com',
                'password' => 'pass',
                'password_confirmation' => 'pass',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['password']);

        // Test password mismatch
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/register', [
                'name' => 'John Doe',
                'email' => 'test@example.com',
                'password' => 'password123',
                'password_confirmation' => 'different123',
                '_token' => 'test-token',
            ]);
        $response->assertSessionHasErrors(['password']);

        // Assert no new users were created
        $this->assertCount($initialUserCount, User::all());
        $this->assertGuest();
    }

    /**
     * T015: Test that authenticated user is redirected from register page
     */
    public function test_authenticated_user_is_redirected_from_register_page(): void
    {
        $user = User::factory()->create();

        // Act as authenticated user using web guard
        $response = $this->actingAs($user, 'web')->get('/register');

        // Should redirect to home
        $response->assertRedirect('/');
    }
}
