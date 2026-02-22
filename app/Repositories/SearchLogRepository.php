<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SearchLogRepository
 * 
 * Handles all database queries for SearchLog.
 * Centralizes query building and user-scoped filtering.
 */
class SearchLogRepository
{
    /**
     * Create a base query for search logs.
     */
    public function query(): Builder
    {
        return SearchLog::query();
    }

    /**
     * Apply user-based authorization filter to a query.
     * 
     * Admins see all logs, regular users see only their own.
     */
    public function scopeToUser(Builder $query, User $user, ?int $filterUserId = null): Builder
    {
        if (!$user->is_admin) {
            // Regular users can only see their own logs
            $query->where('user_id', $user->id);
        } elseif ($filterUserId !== null) {
            // Admin can filter by specific user_id
            $query->where('user_id', $filterUserId);
        }
        // Admin without filter sees all logs (no where clause)

        return $query;
    }

    /**
     * Apply common filters to a query.
     */
    public function applyFilters(
        Builder $query,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null,
        ?string $status = null,
        ?float $minExecutionTime = null,
        ?float $maxExecutionTime = null
    ): Builder {
        $query->byDateRange($fromDate, $toDate);
        $query->bySearchType($searchType);
        $query->byStatus($status);
        $query->byExecutionTime($minExecutionTime, $maxExecutionTime);

        return $query;
    }

    /**
     * Build a complete search logs list query with all filters applied.
     */
    public function buildListQuery(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null,
        ?string $status = null,
        ?float $minExecutionTime = null,
        ?float $maxExecutionTime = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc'
    ): Builder {
        $query = $this->query()->with('user');

        $this->scopeToUser($query, $user, $filterUserId);
        $this->applyFilters($query, $fromDate, $toDate, $searchType, $status, $minExecutionTime, $maxExecutionTime);

        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    /**
     * Get basic metrics aggregation.
     */
    public function getBasicMetrics(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null
    ): object {
        $query = $this->query();

        $this->scopeToUser($query, $user, $filterUserId);
        $query->byDateRange($fromDate, $toDate);
        $query->bySearchType($searchType);

        return $query->select([
            DB::raw('COUNT(*) as total_searches'),
            DB::raw('SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as successful_searches'),
            DB::raw('SUM(CASE WHEN status = "failure" THEN 1 ELSE 0 END) as failed_searches'),
            DB::raw('SUM(CASE WHEN status = "timeout" THEN 1 ELSE 0 END) as timeout_searches'),
            DB::raw('AVG(execution_time) as average_execution_time'),
            DB::raw('AVG(result_count) as average_result_count'),
            DB::raw('SUM(CASE WHEN result_count = 0 THEN 1 ELSE 0 END) as zero_result_searches'),
            DB::raw('COUNT(DISTINCT user_id) as unique_users'),
            DB::raw('SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) as anonymous_searches'),
        ])->first();
    }

    /**
     * Get searches grouped by type.
     */
    public function getSearchesByType(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        $query = $this->query()
            ->select([
                'search_type',
                DB::raw('COUNT(*) as count'),
            ])
            ->groupBy('search_type');

        $this->scopeToUser($query, $user, $filterUserId);
        $query->byDateRange($fromDate, $toDate);

        return $query->get()
            ->pluck('count', 'search_type')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * Get searches grouped by day.
     */
    public function getSearchesByDay(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        $query = $this->query()
            ->select([
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
            ])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date', 'asc');

        $this->scopeToUser($query, $user, $filterUserId);
        $query->byDateRange($fromDate, $toDate);

        return $query->get()->map(fn ($item) => [
            'date' => $item->date,
            'count' => (int) $item->count,
        ])->all();
    }

    /**
     * Get execution times ordered for percentile calculations.
     */
    public function getExecutionTimesOrdered(
        User $user,
        ?int $filterUserId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $searchType = null
    ): Builder {
        $query = $this->query();

        $this->scopeToUser($query, $user, $filterUserId);
        $query->byDateRange($fromDate, $toDate);
        $query->bySearchType($searchType);

        return $query->orderBy('execution_time', 'asc');
    }

    /**
     * Get total count of all search logs.
     */
    public function getTotalCount(): int
    {
        return SearchLog::count();
    }

    /**
     * Get search volume data grouped by date.
     */
    public function getSearchVolumeByDate(int $days = 7): Collection
    {
        $startDate = now()->subDays($days)->startOfDay();
        
        return SearchLog::query()
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', $startDate)
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get search volume grouped by date and search_type.
     *
     * @return array<string, array<int, array{date: string, count: int}>>
     */
    public function getSearchVolumeByDateAndType(int $days = 7): array
    {
        $startDate = now()->subDays($days)->startOfDay();

        $rows = SearchLog::query()
            ->select(
                DB::raw('DATE(created_at) as date'),
                'search_type',
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy('date', 'search_type')
            ->orderBy('date', 'asc')
            ->get();

        return $rows
            ->groupBy('search_type')
            ->map(fn ($items) => $items->map(fn ($item) => [
                'date'  => $item->date,
                'count' => (int) $item->count,
            ])->values()->all())
            ->all();
    }

    /**
     * Get search volume grouped by hour of day (0–23), across all data.
     *
     * @return array<int, array{hour: int, count: int}>
     */
    public function getSearchVolumeByHour(): array
    {
        return SearchLog::query()
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('COUNT(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour', 'asc')
            ->get()
            ->keyBy(fn ($row) => (int) $row->hour)
            ->pipe(function ($rows) {
                return collect(range(0, 23))->map(fn ($h) => [
                    'hour'  => $h,
                    'count' => (int) ($rows->get($h)?->count ?? 0),
                ])->values()->all();
            });
    }

    /**
     * Get top N query strings per hour of day.
     *
     * @return array<int, array{hour: int, top_queries: array<int, array{query_string: string, count: int}>}>
     */
    public function getTopQueriesByHour(int $topN = 3): array
    {
        $rows = SearchLog::query()
            ->select([
                DB::raw('HOUR(created_at) as hour'),
                'query_string',
                DB::raw('COUNT(*) as count'),
            ])
            ->groupBy('hour', 'query_string')
            ->orderBy('hour')
            ->orderBy('count', 'desc')
            ->get()
            ->each(fn ($row) => $row->hour = (int) $row->hour);

        return collect(range(0, 23))->map(function ($hour) use ($rows, $topN) {
            $queries = $rows
                ->where('hour', $hour)
                ->take($topN)
                ->map(fn ($r) => [
                    'query_string' => $r->query_string,
                    'count'        => (int) $r->count,
                ])
                ->values()
                ->all();

            return ['hour' => $hour, 'top_queries' => $queries];
        })->all();
    }
}
