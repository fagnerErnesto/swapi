<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Swapi\PeopleService;
use Illuminate\Http\Request;
use Illuminate\Http\Client\RequestException;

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
