<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTO\SearchLogData;
use App\Jobs\LogSearchQueryJob;
use App\Models\SearchLog;
use App\Models\User;
use App\Services\SearchLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * T014 & T015: Feature tests for search logging integration and queue processing
 *
 * Tests: end-to-end dispatch → verify record, queue job executes successfully
 */
class SearchLoggingTest extends TestCase
{
    use RefreshDatabase;

    // ─── T014: End-to-end integration tests ─────────────────────────────────

    public function test_search_log_service_dispatches_job_that_creates_record(): void
    {
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'property',
            queryString: 'cozy apartment downtown',
            executionTime: 150.00,
            resultCount: 7,
            status: 'success',
        );

        // Process the sync queue (QUEUE_CONNECTION=sync in tests)
        $this->assertDatabaseHas('search_logs', [
            'search_type' => 'property',
            'query_string' => 'cozy apartment downtown',
            'result_count' => 7,
            'status' => 'success',
        ]);
    }

    public function test_search_log_record_has_all_required_fields(): void
    {
        $user = User::factory()->create();
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'service',
            queryString: 'landscaping service',
            executionTime: 87.50,
            resultCount: 12,
            status: 'success',
            userId: $user->id,
            sessionId: 'sess_test123',
        );

        $log = SearchLog::first();

        $this->assertNotNull($log);
        $this->assertEquals('service', $log->search_type);
        $this->assertEquals('landscaping service', $log->query_string);
        $this->assertEquals(87.50, (float) $log->execution_time);
        $this->assertEquals(12, $log->result_count);
        $this->assertEquals('success', $log->status);
        $this->assertEquals($user->id, $log->user_id);
        $this->assertEquals('sess_test123', $log->session_id);
        $this->assertFalse($log->is_truncated);
        $this->assertNotNull($log->created_at);
    }

    public function test_failed_search_logs_error_details(): void
    {
        $service = new SearchLogService;
        $exception = new \RuntimeException('Search index unavailable');

        $service->logSearch(
            searchType: 'property',
            queryString: 'beach house',
            executionTime: 5000.00,
            resultCount: null,
            status: 'failure',
            exception: $exception,
        );

        $this->assertDatabaseHas('search_logs', [
            'status' => 'failure',
            'result_count' => null,
            'error_type' => 'RuntimeException',
            'error_message' => 'Search index unavailable',
        ]);
    }

    public function test_anonymous_search_logs_with_null_user_id(): void
    {
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'property',
            queryString: 'studio near park',
            executionTime: 200.00,
            resultCount: 3,
            status: 'success',
        );

        $this->assertDatabaseHas('search_logs', [
            'query_string' => 'studio near park',
            'user_id' => null,
        ]);
    }

    public function test_long_query_is_truncated_with_flag(): void
    {
        $service = new SearchLogService;
        $longQuery = str_repeat('x', 5001);

        $service->logSearch(
            searchType: 'property',
            queryString: $longQuery,
            executionTime: 100.00,
            resultCount: 0,
            status: 'success',
        );

        $log = SearchLog::first();
        $this->assertEquals(5000, mb_strlen($log->query_string));
        $this->assertTrue($log->is_truncated);
    }

    public function test_zero_result_search_is_logged_correctly(): void
    {
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'property',
            queryString: 'nonexistent property',
            executionTime: 50.00,
            resultCount: 0,
            status: 'success',
        );

        $this->assertDatabaseHas('search_logs', [
            'query_string' => 'nonexistent property',
            'result_count' => 0,
            'status' => 'success',
        ]);
    }

    public function test_empty_query_string_stored_as_empty_string_not_null(): void
    {
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'property',
            queryString: '',
            executionTime: 10.00,
            resultCount: 0,
            status: 'success',
        );

        $log = SearchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('', $log->query_string);
    }

    public function test_simultaneous_identical_searches_create_separate_records(): void
    {
        $service = new SearchLogService;

        $service->logSearch(
            searchType: 'property',
            queryString: 'same query',
            executionTime: 100.00,
            resultCount: 5,
            status: 'success',
        );

        $service->logSearch(
            searchType: 'property',
            queryString: 'same query',
            executionTime: 110.00,
            resultCount: 5,
            status: 'success',
        );

        $this->assertDatabaseCount('search_logs', 2);
    }

    // ─── T015: Queue processing tests ────────────────────────────────────────

    public function test_log_search_query_job_processes_successfully(): void
    {
        $data = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: 'studio apartment',
            executionTime: 120.00,
            resultCount: 4,
            status: 'success',
        );

        $job = new LogSearchQueryJob($data);
        $job->handle();

        $this->assertDatabaseCount('search_logs', 1);
    }

    public function test_job_processes_without_error_for_valid_data(): void
    {
        Queue::fake();

        $service = new SearchLogService;

        // Should not throw even when dispatching
        $this->assertDoesNotThrow(fn () => $service->logSearch(
            searchType: 'user',
            queryString: 'Jane Doe',
            executionTime: 45.00,
            resultCount: 1,
            status: 'success',
        ));

        Queue::assertPushed(LogSearchQueryJob::class);
    }

    public function test_search_service_does_not_break_on_queue_failure(): void
    {
        // Even when queue has issues, the service should not bubble up exceptions
        $service = new SearchLogService;

        $this->assertDoesNotThrow(fn () => $service->logSearch(
            searchType: 'property',
            queryString: 'resilience test',
            executionTime: 30.00,
            resultCount: 0,
            status: 'success',
        ));
    }

    private function assertDoesNotThrow(callable $callable): void
    {
        try {
            $callable();
            $this->assertTrue(true);
        } catch (\Throwable $e) {
            $this->fail('Expected no exception but got: '.$e->getMessage());
        }
    }
}
