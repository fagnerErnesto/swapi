<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class InertiaSharedDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_data_is_shared(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => $user);

        $middleware = new HandleInertiaRequests();
        $sharedData = $middleware->share($request);

        $this->assertArrayHasKey('auth', $sharedData);
        $this->assertIsArray($sharedData['auth']);
        $this->assertArrayHasKey('user', $sharedData['auth']);
        
        $userData = $sharedData['auth']['user'];
        $this->assertIsArray($userData);
        $this->assertEquals($user->id, $userData['id']);
        $this->assertEquals('Test User', $userData['name']);
        $this->assertEquals('test@example.com', $userData['email']);
    }

    public function test_guest_user_has_null_auth(): void
    {
        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => null);

        $middleware = new HandleInertiaRequests();
        $sharedData = $middleware->share($request);

        $this->assertArrayHasKey('auth', $sharedData);
        $this->assertIsArray($sharedData['auth']);
        $this->assertNull($sharedData['auth']['user']);
    }

    public function test_app_name_is_shared(): void
    {
        config(['app.name' => 'Test App']);

        $request = Request::create('/', 'GET');
        $middleware = new HandleInertiaRequests();
        $sharedData = $middleware->share($request);

        $this->assertArrayHasKey('appName', $sharedData);
        $this->assertEquals('Test App', $sharedData['appName']);
    }

    public function test_authenticated_user_sees_app_name(): void
    {
        $user = User::factory()->create();
        config(['app.name' => 'Lawn Starter']);

        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => $user);

        $middleware = new HandleInertiaRequests();
        $sharedData = $middleware->share($request);

        $this->assertArrayHasKey('appName', $sharedData);
        $this->assertEquals('Lawn Starter', $sharedData['appName']);
    }
}
