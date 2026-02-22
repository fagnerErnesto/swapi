<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\Swapi\FilmsService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use function App\Http\Controllers\Api\response;

class FilmsController extends Controller
{
    protected FilmsService $filmsService;

    public function __construct(FilmsService $filmsService)
    {
        $this->filmsService = $filmsService;
    }

    /**
     * Display a listing of films
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    #[OA\Get(
        path: '/api/v1/swapi/films',
        tags: ['SWAPI - Films'],
        summary: 'Get list of Star Wars films',
        description: 'Retrieves a paginated list of Star Wars films from SWAPI. Requires authentication.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'page',
                in: 'query',
                description: 'Page number for pagination',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1, minimum: 1)
            ),
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                description: 'Number of results per page',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 10, minimum: 1, maximum: 100)
            ),
            new OA\Parameter(
                name: 'title',
                in: 'query',
                description: 'Filter by film title (case-insensitive partial match)',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'Hope')
            ),
            new OA\Parameter(
                name: 'extended',
                in: 'query',
                description: 'Include extended details for each film',
                required: false,
                schema: new OA\Schema(type: 'boolean', default: false)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/PaginatedFilmsResponse')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 500, description: 'External API error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
    public function index(Request $request)
    {
        try {
            $page = (int) $request->get('page', 1);
            $limit = (int) $request->get('limit', 10);
            $title = $request->get('title');
            $extended = $request->boolean('extended', false);

            $response = $this->filmsService->search($title, $page, $limit, $extended);

            return $response->toResponse($request);
        } catch (RequestException $e) {
            return response()->json([
                'error' => 'Failed to fetch films from SWAPI',
                'message' => $e->getMessage(),
            ], $e->response?->status() ?? 500);
        }
    }

    /**
     * Display the specified film
     *
     * @param Request $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    #[OA\Get(
        path: '/api/v1/swapi/films/{id}',
        tags: ['SWAPI - Films'],
        summary: 'Get a specific Star Wars film',
        description: 'Retrieves detailed information about a specific Star Wars film by ID. Requires authentication.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'Film ID',
                required: true,
                schema: new OA\Schema(type: 'string', example: '1')
            ),
            new OA\Parameter(
                name: 'extended',
                in: 'query',
                description: 'Include extended details',
                required: false,
                schema: new OA\Schema(type: 'boolean', default: false)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/SingleFilmResponse')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 404, description: 'Film not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 500, description: 'External API error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
    public function show(Request $request, string $id)
    {
        try {
            $extended = $request->boolean('extended', false);

            $response = $this->filmsService->getById($id, $extended);

            return $response->toResponse($request);
        } catch (RequestException $e) {
            return response()->json([
                'error' => 'Failed to fetch film from SWAPI',
                'message' => $e->getMessage(),
            ], $e->response?->status() ?? 500);
        }
    }
}
