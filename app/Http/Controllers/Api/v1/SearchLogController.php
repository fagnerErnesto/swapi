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
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/v1/search-logs',
        tags: ['Search Logs'],
        summary: 'Get list of search logs',
        description: 'Retrieves paginated search logs with filtering. Regular users see only their own logs, admins can see all logs.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'user_id',
                in: 'query',
                description: 'Filter by user ID (admin only)',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'from_date',
                in: 'query',
                description: 'Start date for filtering (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-01-01')
            ),
            new OA\Parameter(
                name: 'to_date',
                in: 'query',
                description: 'End date for filtering (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-12-31')
            ),
            new OA\Parameter(
                name: 'search_type',
                in: 'query',
                description: 'Filter by search type',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'people')
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Filter by status',
                required: false,
                schema: new OA\Schema(type: 'string', enum: ['success', 'failure', 'timeout'], example: 'success')
            ),
            new OA\Parameter(
                name: 'min_execution_time',
                in: 'query',
                description: 'Minimum execution time in milliseconds',
                required: false,
                schema: new OA\Schema(type: 'number', example: 100)
            ),
            new OA\Parameter(
                name: 'max_execution_time',
                in: 'query',
                description: 'Maximum execution time in milliseconds',
                required: false,
                schema: new OA\Schema(type: 'number', example: 5000)
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                description: 'Field to sort by',
                required: false,
                schema: new OA\Schema(type: 'string', default: 'created_at', example: 'created_at')
            ),
            new OA\Parameter(
                name: 'sort_order',
                in: 'query',
                description: 'Sort order',
                required: false,
                schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc', example: 'desc')
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                description: 'Results per page',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 50, minimum: 1, maximum: 100, example: 50)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/SearchLogCollection')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 403, description: 'Forbidden - Unauthorized access to other users\' search logs', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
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
    #[OA\Get(
        path: '/api/v1/search-logs/{id}',
        tags: ['Search Logs'],
        summary: 'Get single search log',
        description: 'Retrieves a specific search log by ID. Users can only view their own logs unless they are admins.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'Search log ID',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/SearchLogResource')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 403, description: 'Forbidden - Unauthorized access to this search log', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Search log not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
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
    #[OA\Get(
        path: '/api/v1/search-logs/metrics',
        tags: ['Search Logs'],
        summary: 'Get search analytics metrics',
        description: 'Retrieves aggregated search analytics including success rates, execution times, popular queries, and trends.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'user_id',
                in: 'query',
                description: 'Filter metrics by user ID (admin only)',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'search_type',
                in: 'query',
                description: 'Filter by search type',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'people')
            ),
            new OA\Parameter(
                name: 'from_date',
                in: 'query',
                description: 'Start date (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-01-01')
            ),
            new OA\Parameter(
                name: 'to_date',
                in: 'query',
                description: 'End date (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-12-31')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/SearchMetricsResponse')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 403, description: 'Forbidden - Unauthorized access to other users\' search logs', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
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
    #[OA\Get(
        path: '/api/v1/search-logs/popular-queries',
        tags: ['Search Logs'],
        summary: 'Get popular search queries',
        description: 'Retrieves the most frequently executed search queries with frequency counts.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                description: 'Number of results',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 10, minimum: 1, maximum: 100, example: 10)
            ),
            new OA\Parameter(
                name: 'search_type',
                in: 'query',
                description: 'Filter by search type',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'people')
            ),
            new OA\Parameter(
                name: 'from_date',
                in: 'query',
                description: 'Start date (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-01-01')
            ),
            new OA\Parameter(
                name: 'to_date',
                in: 'query',
                description: 'End date (YYYY-MM-DD)',
                required: false,
                schema: new OA\Schema(type: 'string', format: 'date', example: '2024-12-31')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/PopularQueriesResponse')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError'))
        ]
    )]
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
