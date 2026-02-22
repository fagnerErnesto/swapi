<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\Swapi\PeopleService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use function App\Http\Controllers\Api\response;

class PeopleController extends Controller
{
    protected PeopleService $peopleService;

    public function __construct(PeopleService $peopleService)
    {
        $this->peopleService = $peopleService;
    }

    /**
     * Display a listing of people
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    #[OA\Get(
        path: '/api/v1/swapi/people',
        tags: ['SWAPI - People'],
        summary: 'Get list of Star Wars characters',
        description: 'Retrieves a paginated list of Star Wars characters from SWAPI. Requires authentication.',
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
                name: 'name',
                in: 'query',
                description: 'Filter by character name (case-insensitive partial match)',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'Luke')
            ),
            new OA\Parameter(
                name: 'extended',
                in: 'query',
                description: 'Include extended details for each person',
                required: false,
                schema: new OA\Schema(type: 'boolean', default: false)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/PaginatedPeopleResponse')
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
            $name = $request->get('name');
            $extended = $request->boolean('extended', false);

            $response = $this->peopleService->search($name, $page, $limit, $extended);

            return $response->toResponse($request);
        } catch (RequestException $e) {
            return response()->json([
                'error' => 'Failed to fetch people from SWAPI',
                'message' => $e->getMessage(),
            ], $e->response?->status() ?? 500);
        }
    }

    /**
     * Display the specified person
     *
     * @param Request $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    #[OA\Get(
        path: '/api/v1/swapi/people/{id}',
        tags: ['SWAPI - People'],
        summary: 'Get a specific Star Wars character',
        description: 'Retrieves detailed information about a specific Star Wars character by ID. Requires authentication.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'Character ID',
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
                content: new OA\JsonContent(ref: '#/components/schemas/SinglePersonResponse')
            ),
            new OA\Response(response: 401, description: 'Unauthorized', content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')),
            new OA\Response(response: 404, description: 'Character not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 500, description: 'External API error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'))
        ]
    )]
    public function show(Request $request, string $id)
    {
        try {
            $extended = $request->boolean('extended', false);

            $response = $this->peopleService->getById($id, $extended);

            return $response->toResponse($request);
        } catch (RequestException $e) {
            return response()->json([
                'error' => 'Failed to fetch person from SWAPI',
                'message' => $e->getMessage(),
            ], $e->response?->status() ?? 500);
        }
    }
}
