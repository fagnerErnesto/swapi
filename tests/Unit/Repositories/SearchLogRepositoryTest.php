<?php

namespace Tests\Unit\Repositories;

use App\Models\SearchLog;
use App\Models\User;
use App\Repositories\SearchLogRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchLogRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private SearchLogRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new SearchLogRepository();
    }

    public function test_scope_to_user_filters_for_regular_users(): void
    {
        $user1 = User::factory()->create(['is_admin' => false]);
        $user2 = User::factory()->create(['is_admin' => false]);

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $user2->id]);

        $query = $this->repository->query();
        $this->repository->scopeToUser($query, $user1);

        $results = $query->get();

        $this->assertCount(5, $results);
        $results->each(function ($log) use ($user1) {
            $this->assertEquals($user1->id, $log->user_id);
        });
    }

    public function test_scope_to_user_allows_all_logs_for_admin_without_filter(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $admin->id]);

        $query = $this->repository->query();
        $this->repository->scopeToUser($query, $admin);

        $results = $query->get();

        $this->assertCount(8, $results);
    }

    public function test_scope_to_user_filters_for_admin_with_specific_user_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();

        SearchLog::factory()->count(5)->create(['user_id' => $user1->id]);
        SearchLog::factory()->count(3)->create(['user_id' => $admin->id]);

        $query = $this->repository->query();
        $this->repository->scopeToUser($query, $admin, $user1->id);

        $results = $query->get();

        $this->assertCount(5, $results);
        $results->each(function ($log) use ($user1) {
            $this->assertEquals($user1->id, $log->user_id);
        });
    }

    public function test_apply_filters_applies_date_range(): void
    {
        SearchLog::factory()->create(['created_at' => '2025-01-15 12:00:00']);
        SearchLog::factory()->create(['created_at' => '2025-02-15 12:00:00']);
        SearchLog::factory()->create(['created_at' => '2025-03-15 12:00:00']);

        $query = $this->repository->query();
        $this->repository->applyFilters(
            $query,
            fromDate: '2025-02-01',
            toDate: '2025-02-28'
        );

        $results = $query->get();

        $this->assertCount(1, $results);
    }

    public function test_apply_filters_applies_search_type(): void
    {
        SearchLog::factory()->create(['search_type' => 'property']);
        SearchLog::factory()->create(['search_type' => 'service']);
        SearchLog::factory()->create(['search_type' => 'property']);

        $query = $this->repository->query();
        $this->repository->applyFilters($query, searchType: 'property');

        $results = $query->get();

        $this->assertCount(2, $results);
    }

    public function test_apply_filters_applies_status(): void
    {
        SearchLog::factory()->create(['status' => 'success']);
        SearchLog::factory()->create(['status' => 'failure']);
        SearchLog::factory()->create(['status' => 'success']);

        $query = $this->repository->query();
        $this->repository->applyFilters($query, status: 'success');

        $results = $query->get();

        $this->assertCount(2, $results);
    }

    public function test_apply_filters_applies_execution_time_range(): void
    {
        SearchLog::factory()->create(['execution_time' => 100.0]);
        SearchLog::factory()->create(['execution_time' => 500.0]);
        SearchLog::factory()->create(['execution_time' => 1000.0]);

        $query = $this->repository->query();
        $this->repository->applyFilters(
            $query,
            minExecutionTime: 200.0,
            maxExecutionTime: 800.0
        );

        $results = $query->get();

        $this->assertCount(1, $results);
        $this->assertEquals(500.0, $results->first()->execution_time);
    }

    public function test_build_list_query_combines_all_filters(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'search_type' => 'property',
            'status' => 'success',
            'created_at' => '2025-02-15 12:00:00',
        ]);

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'search_type' => 'service',
            'status' => 'success',
            'created_at' => '2025-02-16 12:00:00',
        ]);

        $query = $this->repository->buildListQuery(
            user: $user,
            fromDate: '2025-02-01',
            toDate: '2025-02-28',
            searchType: 'property',
            sortBy: 'created_at',
            sortOrder: 'asc'
        );

        $results = $query->get();

        $this->assertCount(1, $results);
        $this->assertEquals('property', $results->first()->search_type);
    }

    public function test_get_basic_metrics_returns_aggregated_data(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->count(10)->create([
            'user_id' => $user->id,
            'status' => 'success',
            'result_count' => 50,
            'execution_time' => 100.0,
        ]);

        SearchLog::factory()->count(2)->create([
            'user_id' => $user->id,
            'status' => 'failure',
            'result_count' => null,
            'execution_time' => 200.0,
        ]);

        $metrics = $this->repository->getBasicMetrics($user);

        $this->assertEquals(12, $metrics->total_searches);
        $this->assertEquals(10, $metrics->successful_searches);
        $this->assertEquals(2, $metrics->failed_searches);
    }

    public function test_get_searches_by_type_groups_correctly(): void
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

        $result = $this->repository->getSearchesByType($user);

        $this->assertEquals(5, $result['property']);
        $this->assertEquals(3, $result['service']);
    }

    public function test_get_searches_by_day_groups_correctly(): void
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

        $result = $this->repository->getSearchesByDay($user);

        $this->assertCount(2, $result);
        $this->assertEquals('2025-02-15', $result[0]['date']);
        $this->assertEquals(5, $result[0]['count']);
        $this->assertEquals('2025-02-16', $result[1]['date']);
        $this->assertEquals(3, $result[1]['count']);
    }

    public function test_get_execution_times_ordered_returns_sorted_query(): void
    {
        $user = User::factory()->create();

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'execution_time' => 500.0,
        ]);

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'execution_time' => 100.0,
        ]);

        SearchLog::factory()->create([
            'user_id' => $user->id,
            'execution_time' => 300.0,
        ]);

        $query = $this->repository->getExecutionTimesOrdered($user);
        $results = $query->get();

        $this->assertEquals(100.0, $results[0]->execution_time);
        $this->assertEquals(300.0, $results[1]->execution_time);
        $this->assertEquals(500.0, $results[2]->execution_time);
    }
}
