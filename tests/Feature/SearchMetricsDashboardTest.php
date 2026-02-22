<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * T074: Feature test for search metrics dashboard
 * Tests dashboard route, Inertia response, authorization, and metrics data
 */
class SearchMetricsDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test dashboard route returns 200 with Inertia response
     */
    public function test_dashboard_route_returns_inertia_response(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/search-metrics');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('SearchMetrics/Index')
        );
    }

    /**
     * Test unauthenticated users are redirected to login
     */
    public function test_unauthenticated_users_are_redirected(): void
    {
        $response = $this->get('/search-metrics');

        $response->assertRedirect('/login');
    }

    /**
     * Test authenticated users can access dashboard
     */
    public function test_authenticated_users_can_access_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertOk();
    }

    /**
     * Test Inertia response includes metrics data
     */
    public function test_inertia_response_includes_metrics_data(): void
    {
        $user = User::factory()->create();

        // Create sample search logs
        SearchLog::factory()->count(5)->create([
            'search_type' => 'property',
            'status' => 'success',
            'result_count' => 10,
            'execution_time' => 0.15,
        ]);

        SearchLog::factory()->count(3)->create([
            'search_type' => 'service',
            'status' => 'success',
            'result_count' => 0,
            'execution_time' => 0.08,
        ]);

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('SearchMetrics/Index')
            ->has('averageExecutionTimeByType')
            ->has('zeroResultRate')
            ->has('popularQueries')
            ->has('slowQueries')
            ->has('totalSearches')
        );
    }

    /**
     * Test dashboard includes correct total searches count
     */
    public function test_dashboard_includes_correct_total_searches(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(15)->create();

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('totalSearches', 15)
        );
    }

    /**
     * Test dashboard includes zero result rate
     */
    public function test_dashboard_includes_zero_result_rate(): void
    {
        $user = User::factory()->create();

        // 4 zero result searches out of 10 = 40%
        SearchLog::factory()->count(4)->create([
            'status' => 'success',
            'result_count' => 0,
        ]);

        SearchLog::factory()->count(6)->create([
            'status' => 'success',
            'result_count' => 5,
        ]);

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('zeroResultRate', 40)
        );
    }

    /**
     * Test dashboard includes popular queries
     */
    public function test_dashboard_includes_popular_queries(): void
    {
        $user = User::factory()->create();

        // Create searches with duplicate query strings
        SearchLog::factory()->count(5)->create(['query_string' => 'lawn mowing']);
        SearchLog::factory()->count(3)->create(['query_string' => 'tree trimming']);
        SearchLog::factory()->count(2)->create(['query_string' => 'gardening']);

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('popularQueries')
            ->where('popularQueries.0.query_string', 'lawn mowing')
            ->where('popularQueries.0.search_count', 5)
        );
    }

    /**
     * Test dashboard includes slow queries
     */
    public function test_dashboard_includes_slow_queries(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->create([
            'query_string' => 'slow query',
            'execution_time' => 3.5,
        ]);

        SearchLog::factory()->create([
            'query_string' => 'fast query',
            'execution_time' => 0.1,
        ]);

        $response = $this->actingAs($user)
            ->get('/search-metrics');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('slowQueries')
        );
    }
}
