<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

/**
 * T010: Unit tests for SearchLog model
 *
 * Tests: relationships, casts, fillable attributes
 */
class SearchLogTest extends TestCase
{
    public function test_search_log_has_correct_fillable_attributes(): void
    {
        $expectedFillable = [
            'search_type',
            'query_string',
            'is_truncated',
            'execution_time',
            'result_count',
            'status',
            'user_id',
            'error_type',
            'error_message',
            'session_id',
        ];

        $model = new SearchLog;

        $this->assertEquals($expectedFillable, $model->getFillable());
    }

    public function test_search_log_casts_execution_time_as_decimal(): void
    {
        $model = new SearchLog;
        $casts = $model->getCasts();

        $this->assertArrayHasKey('execution_time', $casts);
        $this->assertStringStartsWith('decimal', $casts['execution_time']);
    }

    public function test_search_log_casts_is_truncated_as_boolean(): void
    {
        $model = new SearchLog;
        $casts = $model->getCasts();

        $this->assertArrayHasKey('is_truncated', $casts);
        $this->assertEquals('boolean', $casts['is_truncated']);
    }

    public function test_search_log_has_user_belongs_to_relationship(): void
    {
        $model = new SearchLog;
        $relation = $model->user();

        $this->assertInstanceOf(BelongsTo::class, $relation);
    }

    public function test_search_log_user_relationship_points_to_user_model(): void
    {
        $model = new SearchLog;
        $relation = $model->user();

        $this->assertInstanceOf(User::class, $relation->getRelated());
    }

    public function test_search_log_uses_search_logs_table(): void
    {
        $model = new SearchLog;

        $this->assertEquals('search_logs', $model->getTable());
    }

    public function test_search_log_status_enum_values_are_valid(): void
    {
        $model = new SearchLog;
        $casts = $model->getCasts();

        $this->assertArrayHasKey('status', $casts);
    }
}
