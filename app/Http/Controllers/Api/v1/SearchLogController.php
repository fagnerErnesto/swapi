<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListSearchLogsRequest;
use App\Http\Requests\MetricsSearchLogsRequest;
use App\Http\Resources\SearchLogCollection;
use App\Http\Resources\SearchLogResource;
use App\Models\SearchLog;
use App\Models\User;
use App\Repositories\SearchLogRepository;
use App\Services\SearchAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use function App\Http\Controllers\Api\abort;
use function App\Http\Controllers\Api\response;

/**
 * T049-T052, T055: SearchLogController
 *
 * API controller for search log retrieval and analytics.
 * Delegates to repository and service layers for data access and business logic.
 */
class SearchLogController extends Controller
{
    public function __construct(
        private readonly SearchAnalyticsService $analyticsService,
        private readonly SearchLogRepository $repository
    ) {}

    /**
     * T049: List search logs with filtering, sorting, and pagination.
     */
    public function index(ListSearchLogsRequest $request): SearchLogCollection
    {
        /** @var User $user */
        $user = $request->user();

        // T055: Authorization - check if user can filter by user_id
        if ($request->filled('user_id') && !Gate::allows('filterByUserId', SearchLog::class)) {
            abort(403, 'Unauthorized access to other users\' search logs.');
        }

        // Build query using repository
        $query = $this->repository->buildListQuery(
            user: $user,
            filterUserId: $request->filled('user_id') ? (int) $request->input('user_id') : null,
            fromDate: $request->input('from_date'),
            toDate: $request->input('to_date'),
            searchType: $request->input('search_type'),
            status: $request->input('status'),
            minExecutionTime: $request->input('min_execution_time'),
            maxExecutionTime: $request->input('max_execution_time'),
            sortBy: $request->input('sort_by', 'created_at'),
            sortOrder: $request->input('sort_order', 'desc')
        );

        // T057: Eager loading to avoid N+1
        $perPage = min((int) $request->input('per_page', 50), 100);

        return new SearchLogCollection(
            $query->paginate($perPage)
        );
    }

    /**
     * T050: Show single search log.
     */
    public function show(Request $request, int $id): SearchLogResource
    {
        $searchLog = SearchLog::with('user')->findOrFail($id);

        // Authorization check
        if (!Gate::allows('view', $searchLog)) {
            abort(403, 'Unauthorized access to this search log.');
        }

        return new SearchLogResource($searchLog);
    }

    /**
     * T051: Get aggregated metrics.
     */
    public function metrics(MetricsSearchLogsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Authorization for user_id filter
        if ($request->filled('user_id') && !$user->is_admin) {
            abort(403, 'Unauthorized access to other users\' search logs.');
        }

        // Delegate to analytics service
        $metrics = $this->analyticsService->getMetrics(
            user: $user,
            filterUserId: $request->filled('user_id') ? (int) $request->input('user_id') : null,
            fromDate: $request->input('from_date'),
            toDate: $request->input('to_date'),
            searchType: $request->input('search_type')
        );

        return response()->json([
            'data' => $metrics,
        ]);
    }

    /**
     * T052: Get popular queries.
     */
    public function popularQueries(Request $request): JsonResponse
    {
        $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search_type' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $limit = (int) $request->input('limit', 10);

        $popularQueries = $this->analyticsService->getPopularSearchTerms(
            $limit,
            $request->input('search_type'),
            $request->input('from_date'),
            $request->input('to_date')
        );

        return response()->json([
            'data' => $popularQueries,
        ]);
    }
}
