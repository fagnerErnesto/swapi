<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\SearchLogRepository;
use App\Services\SearchAnalyticsService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SearchMetricsDashboardController
 * Controller for displaying search metrics dashboard via Inertia.js
 */
class SearchMetricsDashboardController extends Controller
{
    public function __construct(
        private readonly SearchAnalyticsService $analyticsService,
        private readonly SearchLogRepository $repository
    ) {}

    /**
     *Display the search metrics dashboard
     * Fetch metrics data and return Inertia response
     */
    public function index(): Response
    {
        // Delegate all data access to service/repository
        $averageExecutionTimeByType = $this->analyticsService->getFormattedAverageExecutionTimeByType();
        $zeroResultRate = $this->analyticsService->getZeroResultRate();
        $popularQueries = $this->analyticsService->getPopularSearchTerms(10);
        $slowQueries = $this->analyticsService->getSlowQueries(2000, 10);
        $totalSearches = $this->repository->getTotalCount();
        $searchVolumeData = $this->repository->getSearchVolumeByDate(7);
        $searchVolumeByType = $this->repository->getSearchVolumeByDateAndType(7);
        $hourlyVolumeData = $this->repository->getSearchVolumeByHour();
        $hourlyTopQueries = $this->repository->getTopQueriesByHour(3);

        // Return Inertia response with metrics data
        return Inertia::render('SearchMetrics/Index', [
            'averageExecutionTimeByType' => $averageExecutionTimeByType,
            'zeroResultRate' => $zeroResultRate,
            'popularQueries' => $popularQueries,
            'slowQueries' => $slowQueries->toArray(),
            'totalSearches' => $totalSearches,
            'searchVolumeData' => $searchVolumeData->map(fn ($item) => [
                'date' => $item->date,
                'count' => (int) $item->count,
            ])->toArray(),
            'searchVolumeByType' => $searchVolumeByType,
            'hourlyVolumeData' => $hourlyVolumeData,
            'hourlyTopQueries' => $hourlyTopQueries,
        ]);
    }
}
