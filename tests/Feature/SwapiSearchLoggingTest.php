<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\LogSearchQueryJob;
use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Feature tests for SWAPI search logging integration
 *
 * Verifies that PeopleService and FilmsService dispatch LogSearchQueryJob
 * when search() and getById() methods are called.
 */
class SwapiSearchLoggingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // ─── People Search Logging ───────────────────────────────────────────────

    public function test_people_search_dispatches_log_job_on_success(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 1,
                'result' => [
                    [
                        'uid' => '1',
                        'name' => 'Yoda',
                        'properties' => [
                            'name' => 'Yoda',
                            'height' => '66',
                            'url' => 'https://www.swapi.tech/api/people/1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people?name=Yoda&page=1&limit=10');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            return $job->searchLogData->searchType === 'swapi_people'
                && $job->searchLogData->queryString === 'Yoda' // Only the search term
                && $job->searchLogData->status === 'success'
                && $job->searchLogData->resultCount === 1
                && $job->searchLogData->executionTime > 0
                && $job->searchLogData->userId === $this->user->id;
        });
    }

    public function test_people_search_creates_search_log_entry(): void
    {
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 2,
                'result' => [
                    ['uid' => '1', 'name' => 'Luke', 'properties' => ['name' => 'Luke']],
                    ['uid' => '2', 'name' => 'Leia', 'properties' => ['name' => 'Leia']],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people?name=Luke');

        $this->assertDatabaseHas('search_logs', [
            'search_type' => 'swapi_people',
            'query_string' => 'Luke', // Only the search term
            'status' => 'success',
            'result_count' => 2,
            'user_id' => $this->user->id,
        ]);

        $log = SearchLog::where('search_type', 'swapi_people')
            ->where('user_id', $this->user->id)
            ->latest()
            ->first();
        
        $this->assertGreaterThan(0, $log->execution_time);
    }

    public function test_people_get_by_id_does_not_log(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people/1' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => [
                        'name' => 'Luke Skywalker',
                        'url' => 'https://www.swapi.tech/api/people/1',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people/1');

        // Details endpoints should NOT create log entries
        Queue::assertNotPushed(LogSearchQueryJob::class);
    }

    public function test_people_get_by_id_with_extended_does_not_log(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people/1*' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => ['name' => 'Luke Skywalker'],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people/1?extended=true');

        // Details endpoints should NOT create log entries (even with extended param)
        Queue::assertNotPushed(LogSearchQueryJob::class);
    }

    public function test_people_search_failure_logs_error_details(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([], 500),
        ]);

        $this->getJson('/api/v1/swapi/people?name=Vader');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            return $job->searchLogData->searchType === 'swapi_people'
                && $job->searchLogData->status === 'failure'
                && $job->searchLogData->resultCount === 0
                && $job->searchLogData->errorType !== null
                && $job->searchLogData->errorMessage !== null;
        });
    }

    // ─── Films Search Logging ────────────────────────────────────────────────

    public function test_films_search_dispatches_log_job_on_success(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([
                'message' => 'ok',
                'total_records' => 1,
                'result' => [
                    [
                        'uid' => '4',
                        'title' => 'A New Hope',
                        'properties' => [
                            'title' => 'A New Hope',
                            'episode_id' => 4,
                            'url' => 'https://www.swapi.tech/api/films/4',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/films?title=Hope&page=1&limit=10');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            return $job->searchLogData->searchType === 'swapi_films'
                && $job->searchLogData->queryString === 'Hope' // Only the search term
                && $job->searchLogData->status === 'success'
                && $job->searchLogData->resultCount === 1
                && $job->searchLogData->userId === $this->user->id;
        });
    }

    public function test_films_search_creates_search_log_entry(): void
    {
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([
                'message' => 'ok',
                'total_records' => 1,
                'result' => [
                    ['uid' => '5', 'title' => 'Empire', 'properties' => ['title' => 'Empire']],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/films?title=Empire');

        $this->assertDatabaseHas('search_logs', [
            'search_type' => 'swapi_films',
            'query_string' => 'Empire', // Only the search term
            'status' => 'success',
            'result_count' => 1,
            'user_id' => $this->user->id,
        ]);

        $log = SearchLog::where('search_type', 'swapi_films')
            ->where('user_id', $this->user->id)
            ->latest()
            ->first();
        
        $this->assertGreaterThan(0, $log->execution_time);
    }

    public function test_films_get_by_id_does_not_log(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films/1' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => [
                        'title' => 'A New Hope',
                        'episode_id' => 4,
                        'url' => 'https://www.swapi.tech/api/films/1',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/films/1');

        // Details endpoints should NOT create log entries
        Queue::assertNotPushed(LogSearchQueryJob::class);
    }

    public function test_films_search_failure_logs_error_details(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([], 500),
        ]);

        $this->getJson('/api/v1/swapi/films?title=Unknown');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            return $job->searchLogData->searchType === 'swapi_films'
                && $job->searchLogData->status === 'failure'
                && $job->searchLogData->resultCount === 0
                && $job->searchLogData->errorType !== null;
        });
    }

    // ─── Query String Format Tests ───────────────────────────────────────────

    public function test_people_search_without_name_logs_empty_string(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 82,
                'results' => [['uid' => '1', 'name' => 'Luke', 'properties' => []]],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people?page=2&limit=20');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            // Browsing without search term logs empty string
            return $job->searchLogData->queryString === '';
        });
    }

    public function test_execution_time_is_measured_accurately(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'result' => [],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people?name=Test');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            // Execution time should be in milliseconds and positive
            return $job->searchLogData->executionTime > 0
                && $job->searchLogData->executionTime < 10000; // Less than 10 seconds
        });
    }

    public function test_result_count_reflects_actual_results(): void
    {
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 3,
                'result' => [
                    ['uid' => '1', 'name' => 'Luke', 'properties' => []],
                    ['uid' => '2', 'name' => 'Leia', 'properties' => []],
                    ['uid' => '3', 'name' => 'Han', 'properties' => []],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/people?name=L');

        $log = SearchLog::where('search_type', 'swapi_people')
            ->where('user_id', $this->user->id)
            ->latest()
            ->first();
        
        $this->assertEquals(3, $log->result_count);
    }

    public function test_session_id_is_captured_when_available(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'result' => [],
            ], 200),
        ]);

        // Start a session
        $this->withSession(['test' => 'session']);
        $this->getJson('/api/v1/swapi/people?name=Test');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            return $job->searchLogData->sessionId !== null
                && $job->searchLogData->queryString === 'Test'; // Only the search term
        });
    }

    public function test_films_search_without_title_logs_empty_string(): void
    {
        Queue::fake();
        $this->actingAs($this->user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([
                'message' => 'ok',
                'total_records' => 6,
                'results' => [['uid' => '1', 'title' => 'A New Hope', 'properties' => []]],
            ], 200),
        ]);

        $this->getJson('/api/v1/swapi/films?page=1&limit=10');

        Queue::assertPushed(LogSearchQueryJob::class, function ($job) {
            // Browsing without search term logs empty string
            return $job->searchLogData->searchType === 'swapi_films'
                && $job->searchLogData->queryString === '';
        });
    }
}
