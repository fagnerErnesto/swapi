<?php

namespace Tests\Feature\Api;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchLogControllerTest extends TestCase
{
    use RefreshDatabase;

    // T041: Feature test for list endpoint
    public function test_list_search_logs_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/search-logs');
        
        $response->assertUnauthorized();
    }

    public function test_list_search_logs_returns_paginated_results(): void
    {
        $user = User::factory()->create();
        SearchLog::factory()->count(30)->create(['user_id' => $user->id]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/search-logs?per_page=10');
        
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'search_type', 'query_string', 'execution_time', 'status']
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
                'links' => ['first', 'prev', 'next', 'last']
            ])
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonCount(10, 'data');
    }

    public function test_list_search_logs_filters_by_date_range(): void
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
        
        $response = $this->actingAs($user, 'sanctum')->getJson(
            '/api/v1/search-logs?from_date=2025-02-01T00:00:00Z&to_date=2025-02-28T23:59:59Z'
        );
        
        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_search_logs_filters_by_search_type(): void
    {
        $user = User::factory()->create();
        
        SearchLog::factory()->create([
            'user_id' => $user->id,
            'search_type' => 'property',
        ]);
        
        SearchLog::factory()->create([
            'user_id' => $user->id,
            'search_type' => 'service',
        ]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/search-logs?search_type=property');
        
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.search_type', 'property');
    }

    public function test_list_search_logs_sorts_by_field(): void
    {
        $user = User::factory()->create();
        
        SearchLog::factory()->create([
            'user_id' => $user->id,
            'execution_time' => 1000.00,
        ]);
        
        SearchLog::factory()->create([
            'user_id' => $user->id,
            'execution_time' => 3000.00,
        ]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson(
            '/api/v1/search-logs?sort_by=execution_time&sort_order=desc'
        );
        
        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals(3000.00, $data[0]['execution_time']);
        $this->assertEquals(1000.00, $data[1]['execution_time']);
    }

    // T042: Feature test for show endpoint
    public function test_show_search_log_requires_authentication(): void
    {
        $searchLog = SearchLog::factory()->create();
        
        $response = $this->getJson("/api/v1/search-logs/{$searchLog->id}");
        
        $response->assertUnauthorized();
    }

    public function test_show_search_log_returns_single_record(): void
    {
        $user = User::factory()->create();
        $searchLog = SearchLog::factory()->create(['user_id' => $user->id]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson("/api/v1/search-logs/{$searchLog->id}");
        
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id', 'search_type', 'query_string', 'execution_time', 
                    'result_count', 'status', 'created_at', 'updated_at'
                ]
            ])
            ->assertJsonPath('data.id', $searchLog->id);
    }

    public function test_show_search_log_returns_404_for_nonexistent_record(): void
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/search-logs/999999');
        
        $response->assertNotFound();
    }

    // T043: Feature test for metrics endpoint
    public function test_metrics_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/search-logs/metrics');
        
        $response->assertUnauthorized();
    }

    public function test_metrics_endpoint_returns_aggregated_statistics(): void
    {
        $user = User::factory()->create();
        
        // Create sample data
        SearchLog::factory()->count(10)->create([
            'user_id' => $user->id,
            'status' => 'success',
            'result_count' => 50,
        ]);
        
        SearchLog::factory()->count(2)->create([
            'user_id' => $user->id,
            'status' => 'failure',
            'result_count' => null,
        ]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/search-logs/metrics');
        
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_searches',
                    'successful_searches',
                    'failed_searches',
                    'success_rate',
                    'average_execution_time',
                    'zero_result_searches',
                    'zero_result_rate',
                ]
            ]);
    }

    public function test_metrics_endpoint_filters_by_date_range(): void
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
        
        $response = $this->actingAs($user, 'sanctum')->getJson(
            '/api/v1/search-logs/metrics?from_date=2025-02-01T00:00:00Z&to_date=2025-02-28T23:59:59Z'
        );
        
        $response->assertOk();
        $this->assertEquals(1, $response->json('data.total_searches'));
    }

    // T044: Feature test for popular queries endpoint
    public function test_popular_queries_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/search-logs/popular-queries');
        
        $response->assertUnauthorized();
    }

    public function test_popular_queries_endpoint_returns_query_frequency(): void
    {
        $user = User::factory()->create();
        
        SearchLog::factory()->count(5)->create([
            'user_id' => $user->id,
            'query_string' => '3 bedroom house',
        ]);
        
        SearchLog::factory()->count(3)->create([
            'user_id' => $user->id,
            'query_string' => 'apartment downtown',
        ]);
        
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/search-logs/popular-queries?limit=10');
        
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'query_string',
                        'search_count',
                        'average_execution_time',
                    ]
                ]
            ]);
        
        $data = $response->json('data');
        $this->assertEquals('3 bedroom house', $data[0]['query_string']);
        $this->assertEquals(5, $data[0]['search_count']);
    }

    // T045: Performance requirement test
    public function test_90_day_query_completes_in_under_2_seconds(): void
    {
        $user = User::factory()->create();
        
        // Create 90 days worth of data
        $startDate = now()->subDays(90);
        for ($i = 0; $i < 90; $i++) {
            SearchLog::factory()->count(10)->create([
                'user_id' => $user->id,
                'created_at' => $startDate->copy()->addDays($i),
            ]);
        }
        
        $start = microtime(true);
        
        $from = now()->subDays(90)->format('Y-m-d\TH:i:s\Z');
        $to = now()->format('Y-m-d\TH:i:s\Z');
        
        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/search-logs?from_date={$from}&to_date={$to}"
        );
        
        $executionTime = microtime(true) - $start;
        
        $response->assertOk();
        $this->assertLessThan(2.0, $executionTime, 'Query should complete in under 2 seconds');
    }

    // T046: Authorization test
    public function test_users_can_only_see_own_search_logs(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $user2->id]);
        
        $response = $this->actingAs($user1, 'sanctum')->getJson('/api/v1/search-logs');
        
        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
        
        // Verify all returned logs belong to user1
        foreach ($response->json('data') as $log) {
            if (isset($log['user'])) {
                $this->assertEquals($user1->id, $log['user']['id']);
            }
        }
    }

    public function test_users_cannot_view_other_users_search_logs(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $searchLog = SearchLog::factory()->create(['user_id' => $user2->id]);
        
        $response = $this->actingAs($user1, 'sanctum')->getJson("/api/v1/search-logs/{$searchLog->id}");
        
        $response->assertForbidden();
    }

    public function test_admin_users_can_see_all_search_logs(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $user2->id]);
        
        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/search-logs');
        
        $response->assertOk();
        $this->assertCount(8, $response->json('data'));
    }

    public function test_admin_users_can_filter_by_user_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();
        
        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        
        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/v1/search-logs?user_id={$user1->id}");
        
        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
    }

    public function test_non_admin_users_cannot_filter_by_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        
        $response = $this->actingAs($user, 'sanctum')->getJson("/api/v1/search-logs?user_id={$otherUser->id}");
        
        $response->assertForbidden();
    }
}
