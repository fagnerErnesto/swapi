<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SearchLog;
use App\Models\User;
use App\Repositories\SearchLogRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 *SearchAnalyticsService
 *
 * Provides complex analytics queries for search log data.
 * Handles all statistical calculations and aggregations.
 */
class SearchAnalyticsService
{
    public function __construct(
        private readonly SearchLogRepository $repository
    ) {}

    /**
     * Get slow queries above a threshold.
     */
    public function getSlowQueries(float $thresholdMs = 2000.0, int $limit = 10): Collection
    {
        return SearchLog::slowQueries($thresholdMs)
            ->orderBy('execution_time', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get popular search terms with frequency counts.
     */
    public function getPopularSearchTerms(int $limit = 10, ?string $searchType = null, ?string $fromDate = null, ?string $toDate = null): array
    {
        $query = SearchLog::select([
            'query_string',
            'search_type',
            DB::raw('COUNT(*) as search_count'),
            DB::raw('COUNT(DISTINCT user_id) as unique_users'),
            DB::raw('AVG(execution_time) as average_execution_time'),
            DB::raw('AVG(result_count) as average_result_count'),
            DB::raw('MIN(created_at) as first_searched_at'),
            DB::raw('MAX(created_at) as last_searched_at'),
        ])
            ->groupBy('query_string', 'search_type')
            ->orderBy('search_count', 'desc')
            ->limit($limit);

        if ($searchType) {
            $query->where('search_type', $searchType);
        }

        if ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }

        return $query->get()->map(function ($item) {
            return [
                'query_string' => $item->query_string,
                'search_type' => $item->search_type,
                'search_count' => (int) $item->search_count,
                'unique_users' => (int) $item->unique_users,
                'average_execution_time' => round((float) $item->average_execution_time, 2),
                'average_result_count' => round((float) $item->average_result_count, 1),
                'first_searched_at' => $item->first_searched_at,
                'last_searched_at' => $item->last_searched_at,
            ];
        })->all();
    }

    /**
     * Get average execution time grouped by search type.
     */
    public function getAverageExecutionTimeByType(?string $fromDate = null, ?string $toDate = null): array
    {
        $query = SearchLog::select([
            'search_type',
            DB::raw('AVG(execution_time) as avg_time'),
        ])
            ->groupBy('search_type');

        if ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }

        return $query->get()
            ->pluck('avg_time', 'search_type')
            ->map(fn ($time) => round((float) $time, 2))
            ->all();
    }

    /**
     * Calculate the percentage of searches with zero results.
     */
    public function getZeroResultRate(?string $fromDate = null, ?string $toDate = null): float
    {
        $query = SearchLog::where('status', 'success');

        if ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }

        $total = $query->count();
        $zeroResults = (clone $query)->where('result_count', 0)->count();

        return $total > 0 ? round(($zeroResults / $total) * 100, 2) : 0.0;
    }

    /**
     * Get average execution time by type formatted for frontend display.
     * Returns array of objects with search_type and avg_time keys.
     * 
     * @return array<int, array{search_type: string, avg_time: float}>
     */
    public function getFormattedAverageExecutionTimeByType(?string $fromDate = null, ?string $toDate = null): array
    {
        $data = $this->getAverageExecutionTimeByType($fromDate, $toDate);
        
        $formatted = [];
        foreach ($data as $searchType => $avgTime) {
            $formatted[] = [
                'search_type' => $searchType,
                'avg_time' => (float) $avgTime,
            ];
        }
        
        return $formatted;
    }

    /**
     * Calculate median execution time.
     */
    public function calculateMedianExecutionTime(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null
    ): float {
        $query = $this->repository->getExecutionTimesOrdered(
            $user,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        $count = $query->count();
        if ($count === 0) {
            return 0.0;
        }

        $middle = (int) floor($count / 2);

        $median = $query->skip($middle)
            ->take(1)
            ->value('execution_time');

        return round((float) $median, 2);
    }

    /**
     * Calculate percentile execution time (e.g., p95, p99).
     */
    public function calculatePercentileExecutionTime(
        User $user,
        int $percentile,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null
    ): float {
        $query = $this->repository->getExecutionTimesOrdered(
            $user,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        $count = $query->count();
        if ($count === 0) {
            return 0.0;
        }

        $position = (int) ceil($count * ($percentile / 100)) - 1;

        $value = $query->skip($position)
            ->take(1)
            ->value('execution_time');

        return round((float) $value, 2);
    }

    /**
     * Get searches grouped by type for a specific user.
     */
    public function getSearchesByType(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        return $this->repository->getSearchesByType(
            $user,
            $filterUserId,
            $fromDate,
            $toDate
        );
    }

    /**
     * Get searches grouped by day for a specific user.
     */
    public function getSearchesByDay(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        return $this->repository->getSearchesByDay(
            $user,
            $filterUserId,
            $fromDate,
            $toDate
        );
    }

    /**
     * Get complete metrics data for a user.
     */
    public function getMetrics(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null
    ): array {
        // Get basic metrics from repository
        $metrics = $this->repository->getBasicMetrics(
            $user,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        $totalSearches = (int) $metrics->total_searches;
        $successfulSearches = (int) $metrics->successful_searches;
        $zeroResultSearches = (int) $metrics->zero_result_searches;

        $successRate = $totalSearches > 0
            ? round(($successfulSearches / $totalSearches) * 100, 2)
            : 0.0;

        $zeroResultRate = $totalSearches > 0
            ? round(($zeroResultSearches / $totalSearches) * 100, 2)
            : 0.0;

        // Get statistical calculations
        $medianExecutionTime = $this->calculateMedianExecutionTime(
            $user,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        $p95ExecutionTime = $this->calculatePercentileExecutionTime(
            $user,
            95,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        $p99ExecutionTime = $this->calculatePercentileExecutionTime(
            $user,
            99,
            $filterUserId,
            $fromDate,
            $toDate,
            $searchType
        );

        // Get aggregations
        $searchesByType = $this->getSearchesByType($user, $filterUserId, $fromDate, $toDate);
        $searchesByDay = $this->getSearchesByDay($user, $filterUserId, $fromDate, $toDate);

        // Get top queries and slowest queries
        $topQueries = $this->getPopularSearchTerms(
            10,
            $searchType,
            $fromDate,
            $toDate
        );

        $slowestQueries = $this->getSlowQueries(0, 10);

        return [
            'total_searches' => $totalSearches,
            'successful_searches' => $successfulSearches,
            'failed_searches' => (int) $metrics->failed_searches,
            'timeout_searches' => (int) $metrics->timeout_searches,
            'success_rate' => $successRate,
            'average_execution_time' => round((float) $metrics->average_execution_time, 2),
            'median_execution_time' => $medianExecutionTime,
            'p95_execution_time' => $p95ExecutionTime,
            'p99_execution_time' => $p99ExecutionTime,
            'average_result_count' => round((float) $metrics->average_result_count, 2),
            'zero_result_searches' => $zeroResultSearches,
            'zero_result_rate' => $zeroResultRate,
            'unique_users' => (int) $metrics->unique_users,
            'anonymous_searches' => (int) $metrics->anonymous_searches,
            'searches_by_type' => $searchesByType,
            'searches_by_day' => $searchesByDay,
            'top_queries' => $topQueries,
            'slowest_queries' => $slowestQueries->map(fn ($log) => [
                'id' => $log->id,
                'query_string' => $log->query_string,
                'execution_time' => (float) $log->execution_time,
                'created_at' => $log->created_at->toIso8601String(),
            ])->all(),
            'date_range' => [
                'from' => $fromDate,
                'to' => $toDate,
            ],
        ];
    }
}
