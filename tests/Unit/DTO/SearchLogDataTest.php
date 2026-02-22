<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use App\DTO\SearchLogData;
use Tests\TestCase;

/**
 * T011: Unit tests for SearchLogData DTO
 *
 * Tests: construction, query truncation at 5000 chars, error message truncation at 500 chars, toArray
 */
class SearchLogDataTest extends TestCase
{
    public function test_can_create_search_log_data_with_all_fields(): void
    {
        $dto = new SearchLogData(
            searchType: 'property',
            queryString: 'three bedroom house',
            isTruncated: false,
            executionTime: 123.45,
            resultCount: 10,
            status: 'success',
            userId: 1,
            errorType: null,
            errorMessage: null,
            sessionId: 'sess_abc123',
        );

        $this->assertEquals('property', $dto->searchType);
        $this->assertEquals('three bedroom house', $dto->queryString);
        $this->assertFalse($dto->isTruncated);
        $this->assertEquals(123.45, $dto->executionTime);
        $this->assertEquals(10, $dto->resultCount);
        $this->assertEquals('success', $dto->status);
        $this->assertEquals(1, $dto->userId);
        $this->assertNull($dto->errorType);
        $this->assertNull($dto->errorMessage);
        $this->assertEquals('sess_abc123', $dto->sessionId);
    }

    public function test_can_create_search_log_data_with_nullable_fields(): void
    {
        $dto = new SearchLogData(
            searchType: 'service',
            queryString: 'lawn mowing',
            isTruncated: false,
            executionTime: 50.00,
            resultCount: null,
            status: 'failure',
            userId: null,
            errorType: 'DatabaseException',
            errorMessage: 'Connection refused',
            sessionId: null,
        );

        $this->assertNull($dto->resultCount);
        $this->assertNull($dto->userId);
        $this->assertNull($dto->sessionId);
        $this->assertEquals('DatabaseException', $dto->errorType);
    }

    public function test_from_search_truncates_query_string_exceeding_5000_chars(): void
    {
        $longQuery = str_repeat('a', 5001);

        $dto = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: $longQuery,
            executionTime: 100.00,
            resultCount: 0,
            status: 'success',
        );

        $this->assertEquals(5000, mb_strlen($dto->queryString));
        $this->assertTrue($dto->isTruncated);
    }

    public function test_from_search_does_not_truncate_query_string_within_5000_chars(): void
    {
        $normalQuery = str_repeat('a', 4999);

        $dto = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: $normalQuery,
            executionTime: 100.00,
            resultCount: 5,
            status: 'success',
        );

        $this->assertEquals(4999, mb_strlen($dto->queryString));
        $this->assertFalse($dto->isTruncated);
    }

    public function test_from_search_truncates_error_message_exceeding_500_chars(): void
    {
        $longError = str_repeat('e', 501);

        $dto = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: 'test',
            executionTime: 100.00,
            resultCount: null,
            status: 'failure',
            errorMessage: $longError,
        );

        $this->assertEquals(500, mb_strlen($dto->errorMessage));
    }

    public function test_from_search_does_not_truncate_error_message_within_500_chars(): void
    {
        $shortError = 'Short error message';

        $dto = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: 'test',
            executionTime: 100.00,
            resultCount: null,
            status: 'failure',
            errorMessage: $shortError,
        );

        $this->assertEquals($shortError, $dto->errorMessage);
    }

    public function test_to_array_returns_all_fields(): void
    {
        $dto = new SearchLogData(
            searchType: 'user',
            queryString: 'John',
            isTruncated: false,
            executionTime: 75.50,
            resultCount: 3,
            status: 'success',
            userId: 5,
            errorType: null,
            errorMessage: null,
            sessionId: 'sess_xyz',
        );

        $array = $dto->toArray();

        $this->assertArrayHasKey('search_type', $array);
        $this->assertArrayHasKey('query_string', $array);
        $this->assertArrayHasKey('is_truncated', $array);
        $this->assertArrayHasKey('execution_time', $array);
        $this->assertArrayHasKey('result_count', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('user_id', $array);
        $this->assertArrayHasKey('error_type', $array);
        $this->assertArrayHasKey('error_message', $array);
        $this->assertArrayHasKey('session_id', $array);
    }

    public function test_from_search_sets_empty_query_string_not_null(): void
    {
        $dto = SearchLogData::fromSearch(
            searchType: 'property',
            queryString: '',
            executionTime: 10.00,
            resultCount: 0,
            status: 'success',
        );

        $this->assertSame('', $dto->queryString);
        $this->assertFalse($dto->isTruncated);
    }
}
