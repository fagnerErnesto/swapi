<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * T049: Test authenticated user can logout
     */
    public function test_authenticated_user_can_logout(): void
    {
        // Create and authenticate a user
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        // Attempt logout
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/logout', [
                '_token' => 'test-token',
            ]);

        // Assert user is no longer authenticated
        $this->assertGuest('web');
        
        // Assert redirected to home
        $response->assertRedirect('/');
    }

    /**
     * T050: Test logout invalidates session
     */
    public function test_logout_invalidates_session(): void
    {
        // Create and authenticate a user
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        // Store a value in the session
        $this->session(['test_key' => 'test_value']);

        // Attempt logout
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/logout', [
                '_token' => 'test-token',
            ]);

        // Assert session was invalidated (test_key should be gone)
        $response->assertSessionMissing('test_key');
        
        // Assert user is no longer authenticated
        $this->assertGuest('web');
    }

    /**
     * T051: Test logout regenerates CSRF token
     */
    public function test_logout_regenerates_csrf_token(): void
    {
        // Create and authenticate a user
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        // Get initial CSRF token
        $initialToken = csrf_token();

        // Attempt logout
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/logout', [
                '_token' => 'test-token',
            ]);

        // Get new CSRF token after logout
        $newToken = csrf_token();

        // Assert tokens are different (regenerated)
        $this->assertNotEquals($initialToken, $newToken);
        
        // Assert user is logged out
        $this->assertGuest('web');
    }

    /**
     * T052: Test logout redirects to home page
     */
    public function test_logout_redirects_to_home_page(): void
    {
        // Create and authenticate a user
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        // Attempt logout
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/logout', [
                '_token' => 'test-token',
            ]);

        // Assert redirected to home page
        $response->assertRedirect('/');
        
        // Assert user is logged out
        $this->assertGuest('web');
    }

    /**
     * T053: Test guest cannot access logout route
     */
    public function test_guest_cannot_access_logout_route(): void
    {
        // Attempt logout as guest (not authenticated)
        $response = $this->withSession(['_token' => 'test-token'])
            ->post('/logout', [
                '_token' => 'test-token',
            ]);

        // Assert redirected to login page (auth middleware redirect)
        $response->assertRedirect('/login');
        
        // Assert still guest
        $this->assertGuest('web');
    }
}
