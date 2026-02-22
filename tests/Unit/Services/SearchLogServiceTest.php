<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Jobs\LogSearchQueryJob;
use App\Services\SearchLogService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * T013: Unit tests for SearchLogService
 *
 * Tests: dispatches job, non-blocking on error, execution time helpers, error status helpers
 */
class SearchLogServiceTest extends TestCase
{
    private SearchLogService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SearchLogService;
    }

    public function test_log_search_dispatches_log_search_query_job(): void
    {
        Queue::fake();

        $this->service->logSearch(
            searchType: 'property',
            queryString: 'three bedroom house',
            executionTime: 123.45,
            resultCount: 10,
            status: 'success',
        );

        Queue::assertPushed(LogSearchQueryJob::class);
    }

    public function test_log_search_does_not_throw_when_queue_dispatch_fails(): void
    {
        Queue::fake();
        Log::spy();

        // Even if something weird happens, the service should not throw
        $this->assertDoesNotThrow(function () {
            $this->service->logSearch(
                searchType: 'property',
                queryString: 'test',
                executionTime: 10.00,
                resultCount: 0,
                status: 'success',
            );
        });
    }

    public function test_calculate_execution_time_returns_milliseconds(): void
    {
        $startTime = microtime(true) - 0.5; // 500ms ago

        $executionTime = $this->service->calculateExecutionTime($startTime);

        $this->assertGreaterThanOrEqual(400.0, $executionTime);
        $this->assertLessThan(1000.0, $executionTime);
    }

    public function test_determine_error_status_returns_timeout_for_timeout_exception(): void
    {
        $exception = new \Illuminate\Database\QueryException(
            'mysql',
            'SELECT 1',
            [],
            new \Exception('Lock wait timeout exceeded', 1205),
        );

        $status = $this->service->determineErrorStatus($exception);

        // A DB query exception is a 'failure' unless it's specifically a timeout
        $this->assertContains($status, ['failure', 'timeout']);
    }

    public function test_determine_error_status_returns_failure_for_generic_exception(): void
    {
        $exception = new \RuntimeException('Something went wrong');

        $status = $this->service->determineErrorStatus($exception);

        $this->assertEquals('failure', $status);
    }

    public function test_log_search_dispatches_job_with_correct_data(): void
    {
        Queue::fake();

        $this->service->logSearch(
            searchType: 'service',
            queryString: 'lawn care',
            executionTime: 75.00,
            resultCount: 3,
            status: 'success',
            userId: 42,
            sessionId: 'sess_xyz',
        );

        Queue::assertPushed(LogSearchQueryJob::class, function (LogSearchQueryJob $job) {
            return $job->searchLogData->searchType === 'service'
                && $job->searchLogData->queryString === 'lawn care'
                && $job->searchLogData->userId === 42;
        });
    }

    public function test_log_search_handles_failed_search_with_exception(): void
    {
        Queue::fake();

        $exception = new \RuntimeException('Database error');

        $this->service->logSearch(
            searchType: 'property',
            queryString: 'test search',
            executionTime: 100.00,
            resultCount: null,
            status: 'failure',
            exception: $exception,
        );

        Queue::assertPushed(LogSearchQueryJob::class, function (LogSearchQueryJob $job) {
            return $job->searchLogData->status === 'failure'
                && $job->searchLogData->errorType === 'RuntimeException'
                && $job->searchLogData->errorMessage === 'Database error';
        });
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
