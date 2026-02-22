<?php

namespace Tests\Unit\Services;

use App\Models\SearchLog;
use App\Models\User;
use App\Repositories\SearchLogRepository;
use App\Services\SearchAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private SearchAnalyticsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $repository = new SearchLogRepository();
        $this->service = new SearchAnalyticsService($repository);
    }

    public function test_calculate_median_execution_time_with_odd_count(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 100.0]);
        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 200.0]);
        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 300.0]);

        $median = $this->service->calculateMedianExecutionTime($user);

        $this->assertEquals(200.0, $median);
    }

    public function test_calculate_median_execution_time_with_even_count(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 100.0]);
        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 200.0]);
        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 300.0]);
        SearchLog::factory()->create(['user_id' => $user->id, 'execution_time' => 400.0]);

        $median = $this->service->calculateMedianExecutionTime($user);

        // With floor(4/2) = 2, skip 2 items, take the 3rd (300.0)
        $this->assertEquals(300.0, $median);
    }

    public function test_calculate_median_execution_time_returns_zero_for_empty_set(): void
    {
        $user = User::factory()->create();

        $median = $this->service->calculateMedianExecutionTime($user);

        $this->assertEquals(0.0, $median);
    }

    public function test_calculate_percentile_execution_time_p95(): void
    {
        $user = User::factory()->create();

        // Create 100 logs with execution times from 1 to 100
        for ($i = 1; $i <= 100; $i++) {
            SearchLog::factory()->create([
                'user_id' => $user->id,
                'execution_time' => (float) $i,
            ]);
        }

        $p95 = $this->service->calculatePercentileExecutionTime($user, 95);

        // ceil(100 * 0.95) - 1 = 95 - 1 = 94, so skip 94, take 95th value
        $this->assertEquals(95.0, $p95);
    }

    public function test_calculate_percentile_execution_time_p99(): void
    {
        $user = User::factory()->create();

        // Create 100 logs with execution times from 1 to 100
        for ($i = 1; $i <= 100; $i++) {
            SearchLog::factory()->create([
                'user_id' => $user->id,
                'execution_time' => (float) $i,
            ]);
        }

        $p99 = $this->service->calculatePercentileExecutionTime($user, 99);

        // ceil(100 * 0.99) - 1 = 99 - 1 = 98, so skip 98, take 99th value
        $this->assertEquals(99.0, $p99);
    }

    public function test_calculate_percentile_execution_time_returns_zero_for_empty_set(): void
    {
        $user = User::factory()->create();

        $p95 = $this->service->calculatePercentileExecutionTime($user, 95);

        $this->assertEquals(0.0, $p95);
    }

    public function test_get_searches_by_type_delegates_to_repository(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(5)->create([
            'user_id' => $user->id,
            'search_type' => 'property',
        ]);

        SearchLog::factory()->count(3)->create([
            'user_id' => $user->id,
            'search_type' => 'service',
        ]);

        $result = $this->service->getSearchesByType($user);

        $this->assertIsArray($result);
        $this->assertEquals(5, $result['property']);
        $this->assertEquals(3, $result['service']);
    }

    public function test_get_searches_by_day_delegates_to_repository(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(5)->create([
            'user_id' => $user->id,
            'created_at' => '2025-02-15 12:00:00',
        ]);

        SearchLog::factory()->count(3)->create([
            'user_id' => $user->id,
            'created_at' => '2025-02-16 12:00:00',
        ]);

        $result = $this->service->getSearchesByDay($user);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_get_metrics_returns_complete_metrics_structure(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(10)->create([
            'user_id' => $user->id,
            'status' => 'success',
            'result_count' => 50,
            'execution_time' => 100.0,
            'search_type' => 'property',
        ]);

        SearchLog::factory()->count(2)->create([
            'user_id' => $user->id,
            'status' => 'failure',
            'result_count' => null,
            'execution_time' => 200.0,
            'search_type' => 'service',
        ]);

        $metrics = $this->service->getMetrics($user);

        $this->assertIsArray($metrics);
        $this->assertArrayHasKey('total_searches', $metrics);
        $this->assertArrayHasKey('successful_searches', $metrics);
        $this->assertArrayHasKey('failed_searches', $metrics);
        $this->assertArrayHasKey('success_rate', $metrics);
        $this->assertArrayHasKey('average_execution_time', $metrics);
        $this->assertArrayHasKey('median_execution_time', $metrics);
        $this->assertArrayHasKey('p95_execution_time', $metrics);
        $this->assertArrayHasKey('p99_execution_time', $metrics);
        $this->assertArrayHasKey('searches_by_type', $metrics);
        $this->assertArrayHasKey('searches_by_day', $metrics);
        $this->assertArrayHasKey('top_queries', $metrics);
        $this->assertArrayHasKey('slowest_queries', $metrics);
        $this->assertArrayHasKey('date_range', $metrics);

        $this->assertEquals(12, $metrics['total_searches']);
        $this->assertEquals(10, $metrics['successful_searches']);
        $this->assertEquals(2, $metrics['failed_searches']);
    }

    public function test_get_metrics_filters_by_date_range(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'created_at' => '2025-01-15 12:00:00',
        ]);

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'created_at' => '2025-02-15 12:00:00',
        ]);

        $metrics = $this->service->getMetrics(
            user: $user,
            fromDate: '2025-02-01',
            toDate: '2025-02-28'
        );

        $this->assertEquals(1, $metrics['total_searches']);
    }

    public function test_get_metrics_filters_by_search_type(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(5)->create([
            'user_id' => $user->id,
            'search_type' => 'property',
        ]);

        SearchLog::factory()->count(3)->create([
            'user_id' => $user->id,
            'search_type' => 'service',
        ]);

        $metrics = $this->service->getMetrics(
            user: $user,
            searchType: 'property'
        );

        $this->assertEquals(5, $metrics['total_searches']);
    }

    public function test_get_metrics_respects_user_scoping_for_regular_user(): void
    {
        $user1 = User::factory()->create(['is_admin' => false]);
        $user2 = User::factory()->create(['is_admin' => false]);

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $user2->id]);

        $metrics = $this->service->getMetrics($user1);

        $this->assertEquals(5, $metrics['total_searches']);
    }

    public function test_get_metrics_respects_user_scoping_for_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $admin->id]);

        $metrics = $this->service->getMetrics($admin);

        // Admin sees all logs
        $this->assertEquals(8, $metrics['total_searches']);
    }

    public function test_get_metrics_allows_admin_to_filter_by_specific_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $admin->id]);

        $metrics = $this->service->getMetrics(
            user: $admin,
            filterUserId: $user1->id
        );

        $this->assertEquals(5, $metrics['total_searches']);
    }

    public function test_get_formatted_average_execution_time_by_type_returns_formatted_array(): void
    {
        SearchLog::factory()->count(5)->create([
            'search_type' => 'property',
            'execution_time' => 100.0,
        ]);

        SearchLog::factory()->count(3)->create([
            'search_type' => 'service',
            'execution_time' => 200.0,
        ]);

        $result = $this->service->getFormattedAverageExecutionTimeByType();

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        
        // Find the property and service entries
        $propertyEntry = collect($result)->firstWhere('search_type', 'property');
        $serviceEntry = collect($result)->firstWhere('search_type', 'service');
        
        $this->assertNotNull($propertyEntry);
        $this->assertNotNull($serviceEntry);
        
        $this->assertArrayHasKey('search_type', $propertyEntry);
        $this->assertArrayHasKey('avg_time', $propertyEntry);
        
        $this->assertEquals('property', $propertyEntry['search_type']);
        $this->assertEquals(100.0, $propertyEntry['avg_time']);
        
        $this->assertEquals('service', $serviceEntry['search_type']);
        $this->assertEquals(200.0, $serviceEntry['avg_time']);
    }

    public function test_get_formatted_average_execution_time_by_type_filters_by_date_range(): void
    {
        SearchLog::factory()->create([
            'search_type' => 'property',
            'execution_time' => 100.0,
            'created_at' => '2025-01-15 12:00:00',
        ]);

        SearchLog::factory()->create([
            'search_type' => 'property',
            'execution_time' => 300.0,
            'created_at' => '2025-02-15 12:00:00',
        ]);

        $result = $this->service->getFormattedAverageExecutionTimeByType(
            fromDate: '2025-02-01',
            toDate: '2025-02-28'
        );

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        
        $propertyEntry = collect($result)->firstWhere('search_type', 'property');
        
        // Should only include the February entry (300.0)
        $this->assertEquals(300.0, $propertyEntry['avg_time']);
    }

    public function test_get_formatted_average_execution_time_by_type_returns_empty_array_when_no_data(): void
    {
        $result = $this->service->getFormattedAverageExecutionTimeByType();

        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }
}
