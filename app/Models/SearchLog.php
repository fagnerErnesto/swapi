<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * T005 / T018: SearchLog Eloquent model
 *
 * Represents a single search operation persisted in the search_logs table.
 *
 * @property int $id
 * @property string $search_type
 * @property string $query_string
 * @property bool $is_truncated
 * @property float $execution_time
 * @property int|null $result_count
 * @property string $status
 * @property int|null $user_id
 * @property string|null $error_type
 * @property string|null $error_message
 * @property string|null $session_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class SearchLog extends Model
{
    /** @use HasFactory<\Database\Factories\SearchLogFactory> */
    use HasFactory;

    protected $table = 'search_logs';

    protected $fillable = [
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

    /**
     * Retrieve the user that performed the search.
     * Returns null (via withDefault) for anonymous searches.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_truncated' => 'boolean',
            'execution_time' => 'decimal:2',
            'status' => 'string',
            'result_count' => 'integer',
        ];
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeByDateRange($query, ?string $fromDate, ?string $toDate)
    {
        if ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }

        return $query;
    }

    /**
     * Scope a query to filter by search type.
     */
    public function scopeBySearchType($query, ?string $searchType)
    {
        if ($searchType) {
            return $query->where('search_type', $searchType);
        }

        return $query;
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeByStatus($query, ?string $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }

        return $query;
    }

    /**
     * Scope a query to find slow queries.
     * 
     * @param float $thresholdMs Threshold in milliseconds
     */
    public function scopeSlowQueries($query, float $thresholdMs = 2000.0)
    {
        // Convert milliseconds to seconds for database comparison
        $thresholdSeconds = $thresholdMs / 1000.0;
        return $query->where('execution_time', '>', $thresholdSeconds);
    }

    /**
     * Scope a query to filter by execution time range.
     */
    public function scopeByExecutionTime($query, ?float $minTime, ?float $maxTime)
    {
        if ($minTime !== null) {
            $query->where('execution_time', '>=', $minTime);
        }

        if ($maxTime !== null) {
            $query->where('execution_time', '<=', $maxTime);
        }

        return $query;
    }
}
