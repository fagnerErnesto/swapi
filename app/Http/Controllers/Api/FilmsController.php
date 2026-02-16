<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Swapi\FilmsService;
use Illuminate\Http\Request;
use Illuminate\Http\Client\RequestException;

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
